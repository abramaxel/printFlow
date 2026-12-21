<?php

namespace App\Services;

use App\Models\{ProductionBatch, OrderDelivery, Order, OrderItem, OrderHistory, DecisionOverride, QcInspection};
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;

/** UC-24: kirim per batch, boleh parsial. TIDAK mengubah saldo stok. */
class DeliveryService
{
        public function deliver(
        ProductionBatch $batch,
        string|int|float $qty,
        string $method = 'pickup',
        ?string $recipient = null,
        ?string $proof = null,
        ?string $notes = null,
        ?string $idempotencyKey = null,
        ?string $decisionReason = null
    ): array {
        return DB::transaction(function () use ($batch, $qty, $method, $recipient, $proof, $notes, $idempotencyKey, $decisionReason) {
            $batch = ProductionBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $q = D::of($qty);
            if (!D::isPos($q)) throw new \InvalidArgumentException('Kuantitas kirim harus lebih dari nol.');

            $key = $idempotencyKey ?? ('dlv:' . $batch->id . ':' . $q);
            $found = OrderDelivery::where('idempotency_key', $key)->first();
            if ($found) return ['idempotent' => true, 'delivered' => D::fmt($found->delivered_quantity), 'order_completed' => false];

            $already = D::of(OrderDelivery::where('production_batch_id', $batch->id)->sum('delivered_quantity'));
            $allowed = D::sub($batch->qc_passed_quantity, $already);

            if (D::cmp($q, $allowed) > 0) {
                throw new \RuntimeException('Melebihi lulus QC: maksimum ' . D::fmt($allowed) . ', diminta ' . D::fmt($q) . '.');
            }

            // Kirim sebelum seluruh batch lolos QC = keputusan, wajib alasan (PR-05)
            $pending = D::of($batch->qc_defect_pending);
            $shipBeforeFull = D::isPos($pending);
            if ($shipBeforeFull && trim((string) $decisionReason) === '') {
                throw new \InvalidArgumentException(
                    'Masih ada ' . D::fmt($pending) . ' unit belum lolos QC. Isi alasan untuk kirim sekarang, atau pilih tunggu penuh.'
                );
            }

            $cycle = $this->passCycleTag($batch, $already);
            $code  = $this->deliveryCode($batch, $cycle);

            $note = $notes;
            if ($shipBeforeFull) {
                $note = trim(($note !== null && $note !== '' ? $note . ' | ' : '')
                    . 'KIRIM SEBELUM PENUH (' . $code . '): ' . D::fmt($q) . ' dari ' . D::fmt($batch->quantity)
                    . ' unit; sisa ' . D::fmt($pending) . ' masih pengerjaan ulang.');
            }

            $row = OrderDelivery::create([
                'production_batch_id' => $batch->id,
                'order_id' => $batch->orderItem->order_id,
                'delivered_quantity' => $q,
                'delivery_method' => $method,
                'recipient_name' => $recipient,
                'proof_file' => $proof,
                'recorded_by' => auth()->id(),
                'delivered_at' => now(),
                'notes' => $note,
                'idempotency_key' => $key,
                'delivery_code' => $code,
                'qc_cycle_tag' => $cycle,
            ]);

            if ($shipBeforeFull) {
                DecisionOverride::record(
                    'delivery', 'ProductionBatch', $batch->id, 'SHIP_BEFORE_FULL_QC',
                    'Sebagian lulus QC dikirim lebih dahulu; sisa masih pengerjaan ulang.',
                    (string) $decisionReason,
                    ['delivered' => $q, 'qc_passed' => $batch->qc_passed_quantity,
                     'qc_defect_pending' => $pending, 'delivery_code' => $code]
                );
            }

            $total = D::add($already, $q);

            // Batch terkirim hanya bila SELURUH kuantitas terkirim, bukan hanya yang lulus saat ini
            if (D::cmp($total, $batch->quantity) >= 0) {
                $batch->update(['status' => 'delivered']);
            }

            $completed = $this->maybeCompleteOrder($batch->orderItem->order_id);

            return ['idempotent' => false, 'delivered' => D::fmt($q), 'batch_total' => $total,
                    'delivery_code' => $code, 'qc_cycle' => $cycle,
                    'ship_before_full' => $shipBeforeFull, 'order_completed' => $completed, 'delivery_id' => $row->id];
        });
    }

    /** Siklus QC tertua yang unit lulusnya belum terkirim. */
    private function passCycleTag(ProductionBatch $batch, string $already): int
    {
        $cum = '0';
        foreach (QcInspection::where('production_batch_id', $batch->id)->orderBy('cycle_number')->get() as $ins) {
            $cum = D::add($cum, $ins->passed_quantity);
            if (D::cmp($cum, $already) > 0) return (int) $ins->cycle_number;
        }
        return max(1, (int) $batch->rework_cycle);
    }

    /** Kode pembeda: invoice sama, batch sama, siklus QC berbeda. */
    private function deliveryCode(ProductionBatch $batch, int $cycle): string
    {
        $inv = (string) ($batch->orderItem?->order?->invoice_number ?? ('ORD' . $batch->orderItem?->order_id));
        $b   = (string) ($batch->batch_number ?: ('B' . $batch->id));
        $slug  = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $inv), '-');
        $bslug = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $b), '-');
        return 'KRM-' . $slug . '-' . $bslug . '-QC' . $cycle;
    }

    /** Tutup parsial atas keputusan Owner, wajib alasan (PR-05). */
    public function closePartial(ProductionBatch $batch, string $reason): bool
    {
        if (trim($reason) === '') throw new \InvalidArgumentException('Alasan tutup parsial wajib diisi.');

        return DB::transaction(function () use ($batch, $reason) {
            $batch = ProductionBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $batch->update(['status' => 'selesai_parsial']);

            DecisionOverride::record(
                'delivery', 'ProductionBatch', $batch->id, 'PARTIAL_CLOSE',
                'Batch ditutup parsial sebelum seluruh lulus QC dikirim.', $reason,
                ['qc_passed' => $batch->qc_passed_quantity,
                 'delivered' => OrderDelivery::where('production_batch_id', $batch->id)->sum('delivered_quantity')]
            );

            return $this->maybeCompleteOrder($batch->orderItem->order_id);
        });
    }

    /** Pesanan selesai HANYA bila semua batch terkirim atau selesai_parsial. */
    private function maybeCompleteOrder(int $orderId): bool
    {
        $itemIds = OrderItem::where('order_id', $orderId)->pluck('id');
        $batches = ProductionBatch::whereIn('order_item_id', $itemIds)->where('status', '!=', 'cancelled')->get();
        if ($batches->isEmpty()) return false;

        foreach ($batches as $b) {
            if (!in_array($b->status, ['delivered', 'selesai_parsial'], true)) return false;
        }

        $order = Order::find($orderId);
        if ($order && $order->status !== 'completed') {
            $old = $order->status;
            $order->forceFill(['status' => 'completed'])->save();
            OrderHistory::create([
                'order_id' => $orderId,
                'user_id' => auth()->id(),
                'actor_role' => auth()->user()?->role ?? 'system',
                'action' => 'mrp_completed',
                'old_status' => $old, 'new_status' => 'completed',
                'notes' => 'Semua batch produksi dikirim/selesai parsial (UC-24).',
            ]);
        }
        return true;
    }
}