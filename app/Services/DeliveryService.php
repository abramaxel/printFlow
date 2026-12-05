<?php

namespace App\Services;

use App\Models\{ProductionBatch, OrderDelivery, Order, OrderItem, OrderHistory, DecisionOverride};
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
        ?string $idempotencyKey = null
    ): array {
        return DB::transaction(function () use ($batch, $qty, $method, $recipient, $proof, $notes, $idempotencyKey) {
            $batch = ProductionBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $q = D::of($qty);
            if (!D::isPos($q)) throw new \InvalidArgumentException('Kuantitas kirim harus lebih dari nol.');

            $key = $idempotencyKey ?? ('dlv:' . $batch->id . ':' . $q);
            $found = OrderDelivery::where('idempotency_key', $key)->first();
            if ($found) return ['idempotent' => true, 'delivered' => D::fmt($found->delivered_quantity), 'order_completed' => false];

            $already = D::of(OrderDelivery::where('production_batch_id', $batch->id)->sum('delivered_quantity'));
            $allowed = D::sub($batch->qc_passed_quantity, $already);

            // PR-04b: melebihi lulus QC = tolak keras
            if (D::cmp($q, $allowed) > 0) {
                throw new \RuntimeException('Melebihi lulus QC: maksimum ' . $allowed . ', diminta ' . D::fmt($q) . '.');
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
                'notes' => $notes,
                'idempotency_key' => $key,
            ]);

            $total = D::add($already, $q);
            if (D::cmp($total, $batch->qc_passed_quantity) >= 0) {
                $batch->update(['status' => 'delivered']);
            }

            // TIDAK ada mutasi stok di UC-24
            $completed = $this->maybeCompleteOrder($batch->orderItem->order_id);

            return ['idempotent' => false, 'delivered' => D::fmt($q), 'batch_total' => $total, 'order_completed' => $completed, 'delivery_id' => $row->id];
        });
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