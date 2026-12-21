<?php

namespace App\Services;

use App\Models\{Material, MaterialMovement, MaterialBatch, ServiceBom, PurchaseRequest, OrderItem};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class MrpEngine
{
    /**
     * Helper: Ambil harga material dengan aman (support unit_price & price_per_m2)
     */
    private function getMaterialPrice(Material $material): float
    {
        // Prioritas: unit_price -> price_per_m2 -> price (jika ada) -> 0
        return (float) ($material->unit_price ?? $material->price_per_m2 ?? $material->price ?? 0);
    }

    /**
     * UC-10/UC-11: ledakan BOM per item pesanan memakai Persamaan 2.1.
     * Menggantikan method yang hilang (temuan T3-01) · penyebab fatal reservasi.
     *
     * BOM hilang = TANDAI (warning BOM_MISSING), bukan tolak pesanan (PR-02).
     * Hasil diagregasi per material; nilai sebelum & sesudah pembulatan disimpan.
     */
    public function calculateOrderRequirements(\App\Models\Order $order): Collection
    {
        $rows = [];

        foreach ($order->items as $item) {
            $area = \App\Support\Decimal::of($item->area_m2);
            $qty  = (int) ($item->quantity ?? 1);

            $bom = ServiceBom::where('service_id', $item->service_id)
                ->where('is_active', true)
                ->orderByDesc('version')
                ->first();

            $bomItems = $bom ? $bom->items : collect();
            if (!$bom || $bomItems->isEmpty()) {
                // Tanpa BOM: tandai, jangan tolak. Kebutuhan = luas apa adanya.
                $m = $item->material_id ? Material::find($item->material_id) : null;
                if ($m) {
                    $unit    = strtolower(trim((string) $m->unit));
                    $gross   = \App\Support\Decimal::fmt($area);
                    $rounded = $unit === 'pcs' ? \App\Support\Decimal::ceilToInt($area) : $gross;

                    $rows[] = [
                        'order_item_id'         => $item->id,
                        'material_id'           => $m->id,
                        'material_name'         => $m->name,
                        'unit'                  => $unit,
                        'basis_type'            => 'area',
                        'q_pesanan'             => $gross,
                        'gross_before_rounding' => $gross,
                        'gross_after_rounding'  => $rounded,
                        'source'                => 'direct',
                        'bom_id'                => null,
                        'bom_version'           => null,
                        'warning'               => $bom ? 'BOM_EMPTY' : 'BOM_MISSING',
                    ];
                }
                continue;
            }

            foreach ($bomItems as $bi) {
                $r = $bi->calculateRequirement($area, $qty);
                $rows[] = [
                    'order_item_id'         => $item->id,
                    'material_id'           => $bi->material_id,
                    'material_name'         => $bi->material->name ?? '-',
                    'unit'                  => $r['unit'],
                    'basis_type'            => $r['basis_type'],
                    'q_pesanan'             => $r['q_pesanan'],
                    'gross_before_rounding' => $r['gross_before_rounding'],
                    'gross_after_rounding'  => $r['gross_after_rounding'],
                    'source'                => 'bom',
                    'bom_id'                => $bom->id,
                    'bom_version'           => $bom->version,
                    'warning'               => null,
                ];
            }
        }

        return collect($rows)
            ->groupBy('material_id')
            ->map(function ($g) {
                $first = $g->first();
                return [
                    'material_id'            => $first['material_id'],
                    'material_name'          => $first['material_name'],
                    'unit'                   => $first['unit'],
                    'total_needed'           => \App\Support\Decimal::add(...$g->pluck('gross_after_rounding')->all()),
                    'total_before_rounding'  => \App\Support\Decimal::add(...$g->pluck('gross_before_rounding')->all()),
                    'warnings'               => $g->pluck('warning')->filter()->unique()->values()->all(),
                    'lines'                  => $g->values()->all(),
                ];
            })
            ->values();
    }

    /** @deprecated Shim untuk pemanggil lama. Pakai calculateOrderRequirements(). */
    public function calculateRequirements(\App\Models\Order $order, int $warehouseId = 1): Collection
    {
        return $this->calculateOrderRequirements($order);
    }

    // ============================================================
    // UC-16: PENERIMAAN · periksa dulu, baru stok bertambah
    // ============================================================

    /**
     * $opts: receipt_date, expiry_date, rejection_reason_code, rejection_reason,
     *        purchase_request_id, receipt_item_id, supplier, notes,
     *        idempotency_key, batch_number, sub_type, reference_type, reference_id
     */
    public function receiveMaterial(
        Material $material,
        string|int|float $received,
        string|int|float $accepted,
        string|int|float $unitCost,
        array $opts = []
    ): array {
        $D = \App\Support\Decimal::class;

        return DB::transaction(function () use ($material, $received, $accepted, $unitCost, $opts, $D) {
            $recv = $D::of($received);
            $acc  = $D::of($accepted);
            $cost = $D::of($unitCost);
            $receiptDate = $opts['receipt_date'] ?? now()->toDateString();
            $expiry      = $opts['expiry_date'] ?? null;
            $key         = $opts['idempotency_key'] ?? null;

            // (1) PEMERIKSAAN · sebelum stok disentuh
            if (!$D::isPos($recv))  throw new \InvalidArgumentException('Jumlah diterima harus lebih dari nol.');
            if ($D::isNeg($acc))    throw new \InvalidArgumentException('Diterima baik tidak boleh negatif.');
            if ($D::isNeg($cost))   throw new \InvalidArgumentException('Harga satuan tidak boleh negatif.');
            if ($D::cmp($acc, $recv) > 0) throw new \InvalidArgumentException('Diterima baik melebihi jumlah diterima.');

            $rej = $D::sub($recv, $acc);
            if ($D::isPos($rej) && trim((string) ($opts['rejection_reason_code'] ?? '')) === '') {
                throw new \InvalidArgumentException('Penolakan wajib menyertakan kode alasan (PR-05).');
            }

            // PR-04c: kedaluwarsa saat tiba = TOLAK KERAS seluruh baris
            if ($expiry !== null && $expiry !== '' && $expiry <= $receiptDate) {
                throw new \RuntimeException("Kedaluwarsa saat tiba ditolak: expiry {$expiry} <= tanggal terima {$receiptDate}.");
            }

            // (2) Idempotensi
            if ($key) {
                $found = MaterialMovement::where('idempotency_key', 'mm-in:' . $key)->first();
                if ($found) {
                    return [
                        'idempotent'   => true,
                        'accepted'     => $D::of($found->quantity),
                        'rejected'     => $D::of(0),
                        'batch_number' => $found->batch_number,
                        'batch_id'     => $found->material_batch_id,
                        'movement_id'  => $found->id,
                        'stock_after'  => $D::of($found->balance_after),
                        'pr_status'    => null,
                        'outside_pr'   => $D::of(0),
                    ];
                }
            }

            $m = Material::whereKey($material->id)->lockForUpdate()->firstOrFail();

            $batch    = null;
            $movement = null;
            $newStock = $D::of($m->stock);

            // (3) HANYA yang diterima baik yang masuk stok & membentuk batch
            if ($D::isPos($acc)) {
                $newStock = $D::add($m->stock, $acc);

                if ($m->is_batch_tracked) {
                    // Nomor deterministik; material sudah dikunci -> bebas tabrakan
                    $seq = MaterialBatch::where('material_id', $m->id)
                            ->whereDate('received_date', $receiptDate)->count() + 1;
                    $number = $opts['batch_number']
                        ?? 'MB-' . $m->id . '-' . \Carbon\Carbon::parse($receiptDate)->format('Ymd')
                           . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

                    $batch = MaterialBatch::create([
                        'material_id'              => $m->id,
                        'batch_number'             => $number,
                        'initial_quantity'         => $acc,
                        'remaining_quantity'       => $acc,
                        'unit_cost'                => $cost,
                        'received_date'            => $receiptDate,
                        'expiry_date'              => $expiry ?: null,
                        'supplier'                 => $opts['supplier'] ?? null,
                        'status'                   => 'active',
                        'purchase_receipt_item_id' => $opts['receipt_item_id'] ?? null,
                    ]);
                }

                // Harga BELI ke purchase_price; harga JUAL price_per_m2 TIDAK disentuh
                $fill = ['stock' => $newStock];
                if ($D::isPos($cost)) $fill['purchase_price'] = $cost;
                $m->forceFill($fill)->save();

                $movement = $this->writeMovement($m, 'in', $opts['sub_type'] ?? 'increase', $acc, [
                    'material_batch_id' => $batch?->id,
                    'batch_number'      => $batch?->batch_number,
                    'expiry_date'       => $expiry ?: null,
                    'unit_cost'         => $cost,
                    'total_cost'        => $D::mul($acc, $cost),
                    'balance_after'     => $newStock,
                    'idempotency_key'   => $key ? 'mm-in:' . $key : null,
                    'reference_type'    => $opts['reference_type'] ?? 'PurchaseReceipt',
                    'reference_id'      => $opts['reference_id'] ?? null,
                    'notes'             => $opts['notes'] ?? null,
                ]);
            }

            // (4) Akumulasi PR YANG SAMA; kelebihan dicatat di luar PR (I6)
            $prStatus = null;
            $outside  = $D::of(0);
            if (!empty($opts['purchase_request_id']) && $D::isPos($acc)) {
                $pr = \App\Models\PurchaseRequest::whereKey($opts['purchase_request_id'])->lockForUpdate()->first();
                if ($pr) {
                    if ($pr->approved_quantity === null) {
                        $pr->forceFill(['approved_quantity' => $pr->requested_quantity])->save();
                    }
                    $approved = $D::of($pr->approved_quantity);
                    $target   = $D::add($pr->received_quantity, $acc);

                    if ($D::cmp($target, $approved) > 0) {
                        $outside = $D::sub($target, $approved);
                        $target  = $approved;
                    }

                    $pr->forceFill([
                        'received_quantity' => $target,
                        'status' => $D::cmp($target, $approved) >= 0 ? 'received' : 'partially_received',
                    ])->save();
                    $prStatus = $pr->status;
                }
            }

            // (5) Jejak pemeriksaan pada baris BPB
            if (!empty($opts['receipt_item_id'])) {
                \App\Models\PurchaseReceiptItem::whereKey($opts['receipt_item_id'])->update([
                    'quantity_received'     => $recv,
                    'quantity_accepted'     => $acc,
                    'quantity_rejected'     => $rej,
                    'rejection_reason_code' => $opts['rejection_reason_code'] ?? null,
                    'rejection_reason'      => $opts['rejection_reason'] ?? null,
                    'is_outside_pr'         => $D::isPos($outside),
                    'material_batch_id'     => $batch?->id,
                    'batch_number'          => $batch?->batch_number,
                    'purchase_request_id'   => $opts['purchase_request_id'] ?? null,
                ]);
            }

            return [
                'idempotent'   => false,
                'accepted'     => $acc,
                'rejected'     => $rej,
                'batch_number' => $batch?->batch_number,
                'batch_id'     => $batch?->id,
                'movement_id'  => $movement?->id,
                'stock_after'  => $newStock,
                'pr_status'    => $prStatus,
                'outside_pr'   => $outside,
            ];
        });
    }

    /**
     * Shim transisi untuk GoodsReceipt lama: seluruh qty dianggap diterima baik.
     * Gerbang kedaluwarsa TETAP aktif. Kelompok D akan pindah ke receiveMaterial()
     * agar bisa memisah diterima-baik / ditolak.
     */
    public function recordStockIn(
        Material $material,
        float $quantity,
        float $unitCost,
        string $subType = 'increase',
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $batchNumber = null,
        ?Carbon $expiryDate = null,
        ?int $userId = null,
        ?string $notes = null
    ): MaterialMovement {
        $res = $this->receiveMaterial($material, $quantity, $quantity, $unitCost, [
            'expiry_date'     => $expiryDate?->toDateString(),
            'batch_number'    => $batchNumber,
            'notes'           => $notes,
            'sub_type'        => $subType === 'purchase_receipt' ? 'increase' : $subType,
            'reference_type'  => $referenceType,
            'reference_id'    => $referenceId,
            'idempotency_key' => ($referenceType && $referenceId)
                ? $referenceType . ':' . $referenceId . ':' . $material->id : null,
        ]);

        if (empty($res['movement_id'])) {
            throw new \RuntimeException('Penerimaan tidak menghasilkan mutasi (semua ditolak).');
        }
        return MaterialMovement::findOrFail($res['movement_id']);
    }

    // ============================================================
    // UC-15: AMBIL BAHAN · potong FIFO, batas N + Rb, idempoten
    // ============================================================

    /**
     * @param string|null $deviationReason wajib bila memaksa batch di luar urutan FIFO
     * @param int|null    $forceBatchId    pilih batch tertentu (penyimpangan FIFO)
     */
    public function issueMaterial(
        \App\Models\ProductionBatch $batch,
        int $materialId,
        string|int|float $quantity,
        ?string $deviationReason = null,
        ?int $forceBatchId = null,
        ?string $idempotencyKey = null
    ): array {
        $D = \App\Support\Decimal::class;

        return DB::transaction(function () use ($batch, $materialId, $quantity, $deviationReason, $forceBatchId, $idempotencyKey, $D) {
            $qty = $D::of($quantity);
            if (!$D::isPos($qty)) throw new \InvalidArgumentException('Kuantitas ambil harus lebih dari nol.');

            $key = $idempotencyKey ?? ('issue:' . $batch->id . ':' . $materialId . ':' . $qty);
            $done = \App\Models\BatchMaterialIssue::where('idempotency_key', 'like', $key . '%')->get();
            if ($done->isNotEmpty()) {
                return ['idempotent' => true, 'taken' => $D::add(...$done->pluck('quantity')->all()), 'slices' => $done->all()];
            }

            // (1) Kunci material MENAIK dulu, baru requirement, baru batch MENAIK
            $m = Material::whereKey($materialId)->lockForUpdate()->firstOrFail();

            $req = \App\Models\BatchMaterialRequirement::where('production_batch_id', $batch->id)
                ->where('material_id', $materialId)->lockForUpdate()->first();

            // (2) Rb = sisa reservasi batch ini
            $rb = $req ? $D::max(0, $D::sub($req->reserved_quantity, $req->issued_quantity)) : $D::of(0);
            $n  = $m->n;                       // N = U - R
            $limit = $D::add($n, $rb);

            // PR-04b: integritas saldo = blokir keras
            if ($D::cmp($qty, $limit) > 0) {
                throw new \RuntimeException(
                    "Batas ambil terlampaui: maksimum {$limit} {$m->unit} (bebas {$n} + reservasi {$rb}), diminta {$qty}."
                );
            }

            // (3) FIFO waktu nyata · hanya batch layak pakai (I7: kedaluwarsa & blokir dilewati)
            $plan = MaterialBatch::where('material_id', $materialId)->usable()->fifo()->lockForUpdate()->get();

            if ($forceBatchId !== null) {
                $picked = $plan->firstWhere('id', $forceBatchId);
                if (!$picked) throw new \RuntimeException('Batch yang dipilih tidak layak pakai (kedaluwarsa/terblokir/kosong).');
                $head = $plan->first();
                $isDeviation = $head && $head->id !== $forceBatchId;
                if ($isDeviation && trim((string) $deviationReason) === '') {
                    throw new \InvalidArgumentException('Penyimpangan FIFO wajib menyertakan alasan.');
                }
                $plan = collect([$picked]);
            } else {
                $isDeviation = false;
            }

            $sourceTotal = $m->is_batch_tracked
                ? $D::add(...($plan->pluck('remaining_quantity')->all() ?: [0]))
                : $m->s;

            if ($D::cmp($qty, $sourceTotal) > 0) {
                throw new \RuntimeException("Saldo sumber tidak cukup: tersedia {$sourceTotal}, diminta {$qty}.");
            }

            // (4) Potong per batch, catat jejak per potong
            $remaining   = $qty;
            $running     = $D::of($m->stock);
            $totalCost   = $D::of(0);
            $slices      = [];
            $sliceNo     = 0;

            if ($m->is_batch_tracked) {
                foreach ($plan as $b) {
                    if (!$D::isPos($remaining)) break;
                    $take = $D::min($remaining, $b->remaining_quantity);
                    $cost = $D::mul($take, $b->unit_cost);
                    $totalCost = $D::add($totalCost, $cost);

                    $left = $D::sub($b->remaining_quantity, $take);
                    $b->forceFill([
                        'remaining_quantity' => $left,
                        'status' => $D::isZero($left) ? \App\Models\MaterialBatch::STATUS_DEPLETED : $b->status,
                    ])->save();

                    $running = $D::sub($running, $take);
                    $sliceNo++;

                    $slices[] = \App\Models\BatchMaterialIssue::create([
                        'production_batch_id' => $batch->id,
                        'material_id'         => $m->id,
                        'material_batch_id'   => $b->id,
                        'requirement_id'      => $req?->id,
                        'quantity'            => $take,
                        'unit_cost'           => $b->unit_cost,   // biaya batch, BUKAN harga master
                        'total_cost'          => $cost,
                        'issue_type'          => 'production',
                        'rework_cycle'        => $batch->rework_cycle ?? 0,
                        'deviation_from_fifo' => $isDeviation,
                        'deviation_reason'    => $isDeviation ? $deviationReason : null,
                        'idempotency_key'     => $key . ':' . $sliceNo,
                        'issued_by'           => auth()->id(),
                        'issued_at'           => now(),
                    ]);

                    $this->writeMovement($m, 'out', 'production', $take, [
                        'material_batch_id'   => $b->id,
                        'production_batch_id' => $batch->id,
                        'batch_number'        => $b->batch_number,
                        'expiry_date'         => $b->expiry_date,
                        'unit_cost'           => $b->unit_cost,
                        'total_cost'          => $cost,
                        'balance_after'       => $running,
                        'idempotency_key'     => 'mm:' . $key . ':' . $sliceNo,
                        'reference_type'      => 'ProductionBatch',
                        'reference_id'        => $batch->id,
                        'notes'               => 'Ambil bahan batch ' . $batch->batch_number . ' dari ' . $b->batch_number,
                    ]);

                    $remaining = $D::sub($remaining, $take);
                }
            } else {
                $cost = $D::mul($qty, $m->purchase_price);
                $totalCost = $cost;
                $running = $D::sub($running, $qty);
                $sliceNo = 1;

                $slices[] = \App\Models\BatchMaterialIssue::create([
                    'production_batch_id' => $batch->id,
                    'material_id'         => $m->id,
                    'material_batch_id'   => null,   // bahan tidak dilacak batch
                    'requirement_id'      => $req?->id,
                    'quantity'            => $qty,
                    'unit_cost'           => $m->purchase_price,
                    'total_cost'          => $cost,
                    'issue_type'          => 'production',
                    'idempotency_key'     => $key . ':1',
                    'issued_by'           => auth()->id(),
                    'issued_at'           => now(),
                ]);

                $this->writeMovement($m, 'out', 'production', $qty, [
                    'production_batch_id' => $batch->id,
                    'unit_cost'           => $m->purchase_price,
                    'total_cost'          => $cost,
                    'balance_after'       => $running,
                    'idempotency_key'     => 'mm:' . $key . ':1',
                    'reference_type'      => 'ProductionBatch',
                    'reference_id'        => $batch->id,
                    'notes'               => 'Ambil bahan batch ' . $batch->batch_number,
                ]);
            }

            // (5) Aritmetika reservasi: Q <= Rb -> N tetap; Q > Rb -> N turun selisihnya
            $fromReserve = $D::min($qty, $rb);
            $m->forceFill([
                'stock'          => $running,
                'stock_reserved' => $D::max(0, $D::sub($m->stock_reserved, $fromReserve)),
            ])->save();

            if ($req) {
                $issued = $D::add($req->issued_quantity, $qty);
                $req->update([
                    'issued_quantity'   => $issued,
                    'shortage_quantity' => $D::max(0, $D::sub($req->gross_after_rounding, $issued)),
                ]);

                $res = \App\Models\MaterialReservation::where('production_batch_id', $batch->id)
                    ->where('material_id', $materialId)->active()->first();
                if ($res && $D::cmp($issued, $req->reserved_quantity) >= 0) {
                    $res->update(['status' => \App\Models\MaterialReservation::CONSUMED]);
                }
            }

            $batch->update([
                'actual_material_cost' => $D::add($batch->actual_material_cost, $totalCost),
                'started_at' => $batch->started_at ?? now(),
            ]);

            if ($isDeviation && trim((string) $deviationReason) !== '') {
                \App\Models\DecisionOverride::record(
                    'production', 'ProductionBatch', $batch->id, 'FIFO_DEVIATION',
                    'Pengambilan menyimpang dari urutan FIFO.', $deviationReason,
                    ['material_id' => $materialId, 'quantity' => $qty, 'forced_batch' => $forceBatchId]
                );
            }

            return ['idempotent' => false, 'taken' => $qty, 'cost' => $totalCost, 'slices' => $slices];
        });
    }
    
    /** UC-15: kembalikan sisa bahan ke batch asal. Batch kedaluwarsa = tolak keras. */
    public function returnMaterial(
        \App\Models\ProductionBatch $batch,
        int $materialId,
        string|int|float $quantity,
        string $reason,
        ?int $materialBatchId = null,
        ?string $idempotencyKey = null
    ): array {
        $D = \App\Support\Decimal::class;

        return DB::transaction(function () use ($batch, $materialId, $quantity, $reason, $materialBatchId, $idempotencyKey, $D) {
            $qty = $D::of($quantity);
            if (!$D::isPos($qty)) throw new \InvalidArgumentException('Kuantitas kembali harus lebih dari nol.');
            if (trim($reason) === '') throw new \InvalidArgumentException('Alasan pengembalian wajib diisi.');

            $key = $idempotencyKey ?? ('return:' . $batch->id . ':' . $materialId . ':' . $qty);
            if (MaterialMovement::where('idempotency_key', 'mm:' . $key)->exists()) {
                return ['idempotent' => true, 'returned' => $qty];
            }

            $m   = Material::whereKey($materialId)->lockForUpdate()->firstOrFail();
            $req = \App\Models\BatchMaterialRequirement::where('production_batch_id', $batch->id)
                    ->where('material_id', $materialId)->lockForUpdate()->first();

            // Batch asal: yang diminta, atau batch dari pengambilan terakhir
            $originId = $materialBatchId ?? \App\Models\BatchMaterialIssue::where('production_batch_id', $batch->id)
                        ->where('material_id', $materialId)->latest('id')->value('material_batch_id');
            if (!$originId) throw new \RuntimeException('Batch asal tidak ditemukan untuk pengembalian.');

            $origin = MaterialBatch::whereKey($originId)->lockForUpdate()->firstOrFail();

            // I7: batch asal kedaluwarsa/terblokir -> pengembalian DITOLAK
            if (in_array($origin->status, ['expired', 'blocked'], true) || $origin->isExpired()) {
                throw new \RuntimeException('Batch asal sudah kedaluwarsa/terblokir; pengembalian ke batch itu ditolak.');
            }

            // Tidak boleh mengembalikan lebih dari yang diambil
            $issuedNet = $req ? $D::sub($req->issued_quantity, $req->returned_quantity) : $D::of(0);
            if ($D::cmp($qty, $issuedNet) > 0) {
                throw new \RuntimeException("Pengembalian melebihi sisa taken: maksimum {$issuedNet}, diminta {$qty}.");
            }

            $newRemaining = $D::add($origin->remaining_quantity, $qty);
            if ($D::cmp($newRemaining, $origin->initial_quantity) > 0) {
                throw new \RuntimeException('Pengembalian melebihi kapasitas awal batch.');
            }
            $origin->forceFill([
                'remaining_quantity' => $newRemaining,
                'status' => \App\Models\MaterialBatch::STATUS_ACTIVE,
            ])->save();

            $newStock = $D::add($m->stock, $qty);
            $m->forceFill(['stock' => $newStock])->save();

            $req?->update([
                'issued_quantity'   => $D::sub($req->issued_quantity, $qty),
                'returned_quantity' => $D::add($req->returned_quantity, $qty),
                'shortage_quantity' => $D::max(0, $D::sub($req->gross_after_rounding, $D::sub($req->issued_quantity, $qty))),
            ]);

            $this->writeMovement($m, 'in', 'production_return', $qty, [
                'material_batch_id'   => $origin->id,
                'production_batch_id' => $batch->id,
                'batch_number'        => $origin->batch_number,
                'unit_cost'           => $origin->unit_cost,
                'total_cost'          => $D::mul($qty, $origin->unit_cost),
                'balance_after'       => $newStock,
                'idempotency_key'     => 'mm:' . $key,
                'reference_type'      => 'ProductionBatch',
                'reference_id'        => $batch->id,
                'notes'               => 'Kembali sisa ke ' . $origin->batch_number . ': ' . $reason,
            ]);

            return ['idempotent' => false, 'returned' => $qty, 'batch' => $origin->batch_number];
        });
    }

    /** UC-15: tutup pengambilan -> lepas sisa reservasi (Rb) sebagai mutasi release. */
    public function closeIssue(\App\Models\ProductionBatch $batch, int $materialId, ?string $reason = null): array
    {
        $D = \App\Support\Decimal::class;

        return DB::transaction(function () use ($batch, $materialId, $reason, $D) {
            $m   = Material::whereKey($materialId)->lockForUpdate()->firstOrFail();
            $req = \App\Models\BatchMaterialRequirement::where('production_batch_id', $batch->id)
                    ->where('material_id', $materialId)->lockForUpdate()->first();
            if (!$req) return ['released' => $D::of(0)];

            $rb = $D::max(0, $D::sub($req->reserved_quantity, $req->issued_quantity));
            if (!$D::isPos($rb)) return ['released' => $D::of(0)];

            $m->forceFill(['stock_reserved' => $D::max(0, $D::sub($m->stock_reserved, $rb))])->save();

            $req->update([
                'reserved_quantity' => $D::sub($req->reserved_quantity, $rb),
                'shortage_quantity' => $D::max(0, $D::sub($req->gross_after_rounding, $req->issued_quantity)),
            ]);

            \App\Models\MaterialReservation::where('production_batch_id', $batch->id)
                ->where('material_id', $materialId)->active()
                ->update(['status' => \App\Models\MaterialReservation::RELEASED]);

            $this->writeMovement($m, 'release', 'reservation_release', $rb, [
                'production_batch_id' => $batch->id,
                'balance_after'       => $m->stock,
                'idempotency_key'     => 'close:' . $batch->id . ':' . $materialId,
                'reference_type'      => 'ProductionBatch',
                'reference_id'        => $batch->id,
                'notes'               => 'Tutup pengambilan batch ' . $batch->batch_number . ($reason ? ': ' . $reason : ''),
            ]);

            return ['released' => $rb];
        });
    }

    /**
     * @deprecated Shim transisi. Pemanggil lama belum punya konteks batch produksi,
     * поэтому hanya melayani bahan TIDAK dilacak batch. Kelompok D wajib pindah ke issueMaterial().
     */
    public function recordStockOut(
        Material $material,
        float $quantity,
        string $subType = 'production',
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null
    ): array {
        throw new \RuntimeException(
            'recordStockOut() sudah dinonaktifkan: pengambilan bahan wajib melalui issueMaterial() '
            . 'dengan konteks batch produksi (UC-15).'
        );
    }

        // ============================================================
    // UC-12: EVALUASI ROP, EOQ, STATUS, KEDALUWARSA
    // ============================================================

    /** Kedatangan terjadwal: HANYA approved & partially_received, bukan pending. */
    public function scheduledArrival(int $materialId): string
    {
        $D = \App\Support\Decimal::class;
        $rows = \App\Models\PurchaseRequest::where('material_id', $materialId)
            ->whereIn('status', ['approved', 'partially_received'])
            ->get(['requested_quantity', 'approved_quantity', 'received_quantity']);

        $total = $D::of(0);
        foreach ($rows as $pr) {
            $target = $pr->approved_quantity ?? $pr->requested_quantity;
            $total = $D::add($total, $D::max(0, $D::sub($target, $pr->received_quantity)));
        }
        return $total;
    }

        /** UC-12: batch kedaluwarsa diblokir; SEMUA ikatan yang menunjuknya dilepas. */
    public function blockExpiredBatches(): array
    {
        $D = \App\Support\Decimal::class;
        $today = now()->toDateString();

        return DB::transaction(function () use ($D, $today) {
            // (1) Tandai batch aktif yang sudah lewat tanggal kedaluwarsa
            $toExpire = MaterialBatch::where('status', 'active')
                ->whereNotNull('expiry_date')
                ->where('expiry_date', '<', $today)
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($toExpire as $b) {
                $b->update(['status' => 'expired', 'blocked_reason' => 'Kedaluwarsa otomatis (UC-12)']);
            }

            // (2) Lepas SEMUA reservasi aktif yang menunjuk batch tidak layak,
            //     TERMASUK batch yang sudah berstatus expired sebelum pemanggilan ini.
            $reservations = \App\Models\MaterialReservation::active()
                ->whereHas('materialBatch', function ($q) use ($today) {
                    $q->where('status', 'expired')
                      ->orWhere(function ($w) use ($today) {
                          $w->whereNotNull('expiry_date')->where('expiry_date', '<', $today);
                      });
                })
                ->orderBy('material_id')->orderBy('id')
                ->lockForUpdate()->get();

            $materials = Material::whereIn('id', $reservations->pluck('material_id')->unique()->sort()->values())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $released = 0;
            foreach ($reservations as $res) {
                $m = $materials[$res->material_id] ?? null;
                if (!$m) continue;
                $qty = $D::of($res->reserved_quantity);

                $m->forceFill(['stock_reserved' => $D::max(0, $D::sub($m->stock_reserved, $qty))])->save();

                $req = \App\Models\BatchMaterialRequirement::where('production_batch_id', $res->production_batch_id)
                    ->where('material_id', $res->material_id)->lockForUpdate()->first();
                if ($req) {
                    $newReserved = $D::max(0, $D::sub($req->reserved_quantity, $qty));
                    $req->update([
                        'reserved_quantity' => $newReserved,
                        'shortage_quantity' => $D::max(0, $D::sub($req->gross_after_rounding, $D::add($req->issued_quantity, $newReserved))),
                    ]);
                    \App\Models\ProductionBatch::whereKey($res->production_batch_id)
                        ->update(['readiness_status' => \App\Models\ProductionBatch::READINESS_WAITING]);
                }

                $res->update(['status' => 'released']);

                $this->writeMovement($m, 'release', 'expired_release', $qty, [
                    'material_batch_id'   => $res->material_batch_id,
                    'production_batch_id' => $res->production_batch_id,
                    'balance_after'       => $m->stock,
                    'idempotency_key'     => 'exprel:' . $res->id,
                    'reference_type'      => 'MaterialBatch',
                    'reference_id'        => $res->material_batch_id,
                    'notes'               => 'Ikatan dilepas: batch kedaluwarsa (#' . $res->material_batch_id . ')',
                ]);
                $released++;
                $m->refresh();
            }

            return ['blocked' => $toExpire->count(), 'released' => $released];
        });
    }

    /** Enam pesan tindakan (T-2). Semuanya SARAN, tidak memblokir. */
    private function actionMessage(Material $m, string $releaseBy, bool $needsPr, ?\App\Models\PurchaseRequest $pendingPr, $approvedPrs): ?string
    {
        $D = \App\Support\Decimal::class;
        $today = now()->toDateString();
        $lead  = (int) ($m->lead_time_days ?? 0);

        foreach ($approvedPrs as $pr) {
            $eta = $pr->estimated_arrival_date?->toDateString()
                ?? ($pr->approved_at ? $pr->approved_at->copy()->addDays($lead)->toDateString() : null);
            if ($eta && $eta < $today) return 'LEWAT JATUH TEMPO';
        }
        if ($D::isNeg($m->n) && !$pendingPr && $approvedPrs->isEmpty()) return 'KEKURANGAN';
        if ($pendingPr && $releaseBy > $today) return 'TUNDA';
        if ($m->stock_status === 'berlebih' && $pendingPr) return 'TINJAU BATAL';
        if ($releaseBy < $today) return 'PERCEPAT';
        if ($releaseBy === $today && $needsPr) return 'PESAN SEKARANG';
        return null;
    }

    public function runFullMrp(bool $apply = true): Collection
    {
        $D = \App\Support\Decimal::class;
        if ($apply) { $this->blockExpiredBatches(); }
        $results = collect();

        foreach (Material::where('is_active', true)->orderBy('id')->get() as $m) {
            $n         = $m->n;
            $rop       = $m->calculateRop();
            $status    = $m->stock_status;          // empat warna
            $urgency   = $m->procurement_urgency;   // sumbu TERPISAH
            $shortage  = $m->aggregate_shortage;
            $scheduled = $this->scheduledArrival($m->id);
            $max       = $D::of($m->maximum_stock);
            $lead      = (int) ($m->lead_time_days ?? 0);

            // Kekurangan agregat = max(0, kebutuhan menunggu - N - terjadwal)
            $netShortage = $D::max(0, $D::sub($D::sub($shortage, $n), $scheduled));
            $needsPr = $D::cmp($n, $rop) <= 0 || $D::isPos($netShortage);

            $suggest  = $D::fmt(0);
            $basis    = null;
            $warnings = [];

            if ($needsPr) {
                if ($D::isPos($netShortage)) {
                    $suggest = $netShortage;
                    $basis   = 'shortage';           // boleh melewati MAX
                } else {
                    $headroom = $D::isPos($max) ? $D::max(0, $D::sub($max, $n)) : $D::of(0);
                    $eoq = $m->calculateEoq();
                    if ($eoq !== null) {
                        $suggest = $D::isPos($headroom) ? $D::min($eoq, $headroom) : $eoq;
                        $basis   = 'eoq';
                    } else {
                        $suggest = $D::max(0, $D::sub($rop, $n));
                        $basis   = 'lot_for_lot';
                        $warnings[] = 'LOT_FOR_LOT';
                    }
                    if ($D::isPos($headroom)) $suggest = $D::min($suggest, $headroom);
                }

                // MOQ & kelipatan MENANG atas MAX
                $suggest = $m->applyLotSizing($suggest);
                if (strtolower((string) $m->unit) === 'pcs') $suggest = $D::ceilToInt($suggest);

                if ($D::isPos($max) && $D::cmp($D::add($n, $suggest), $max) > 0) {
                    $warnings[] = 'EXCEEDS_MAX';    // PERINGATAN, bukan blokir
                }
                if (!$D::isPos($D::of($m->purchase_price))) $warnings[] = 'NO_PURCHASE_PRICE';
            }

            // Tanggal harus memesan (rilis mundur)
            $earliestNeed = DB::table('batch_material_requirements as r')
                ->join('production_batches as b', 'b.id', '=', 'r.production_batch_id')
                ->where('r.material_id', $m->id)->where('r.shortage_quantity', '>', 0)
                ->whereNotNull('b.needed_by_date')->min('b.needed_by_date');
            $neededBy  = $earliestNeed ?: now()->addDays($lead)->toDateString();
            $releaseBy = \Carbon\Carbon::parse($neededBy)->subDays($lead)->toDateString();

            $pendingPr   = \App\Models\PurchaseRequest::where('material_id', $m->id)->where('status', 'pending')->first();
            $approvedPrs = \App\Models\PurchaseRequest::where('material_id', $m->id)
                            ->whereIn('status', ['approved', 'partially_received'])->get();

            $message = $this->actionMessage($m, $releaseBy, $needsPr, $pendingPr, $approvedPrs);

            // PR otomatis: N <= ROP* ATAU kekurangan agregat > 0
            $prCreated = null;
            if ($apply && $needsPr && $D::isPos($suggest) && !$pendingPr) {
                $prCreated = $this->createPurchaseRequest(
                    $m, $suggest, $urgency,
                    $basis === 'shortage' ? 'MRP: kekurangan agregat' : 'MRP: N <= ROP*',
                    $neededBy
                );
            }

            $results->push([
                'material_id'      => $m->id,
                'material_name'    => $m->name,
                'unit'             => $m->unit ?? 'm2',
                's' => $m->s, 'b' => $m->b, 'u' => $m->u, 'r' => $m->r, 'n' => $n,
                'rop_star'         => $rop,
                'avg_daily_usage'  => $m->getAverageDailyUsage(),
                'status'           => $status,
                'shortage_cause'   => $m->shortage_cause,
                'urgency'          => $urgency,
                'aggregate_shortage' => $shortage,
                'scheduled_arrival'  => $scheduled,
                'net_shortage'       => $netShortage,
                'needs_pr'           => $needsPr,
                'basis'              => $basis,
                'suggested_order_qty'=> $suggest,
                'estimated_cost'     => $D::mul($suggest, $D::of($m->purchase_price)),
                'lead_time_days'     => $lead,
                'needed_by_date'     => $neededBy,
                'release_by_date'    => $releaseBy,
                'action_message'     => $message,
                'warnings'           => $warnings,
                'pr_created'         => $prCreated?->pr_number,
                'pr_existing'        => $pendingPr?->pr_number,
            ]);
        }

        return $results;
    }

    /** T3-17: JANGAN mengubah PR pending diam-diam. Scheduler melewatkan bila sudah ada. */
    private function createPurchaseRequest(
        Material $material,
        string $quantity,
        string $urgency,
        string $reason,
        ?string $neededBy = null
    ): ?\App\Models\PurchaseRequest {
        $D = \App\Support\Decimal::class;

        if (\App\Models\PurchaseRequest::where('material_id', $material->id)->where('status', 'pending')->exists()) {
            return null;
        }

        $attempts = 0;
        while ($attempts < 3) {
            $attempts++;
            try {
                return \App\Models\PurchaseRequest::create([
                    'pr_number'          => \App\Models\PurchaseRequest::generatePrNumber(),
                    'material_id'        => $material->id,
                    'requested_quantity' => $quantity,
                    'unit'               => $material->unit ?? 'm2',
                    'estimated_cost'     => $D::mul($quantity, $D::of($material->purchase_price)),
                    'urgency'            => $urgency,
                    'reason'             => $reason,
                    'status'             => 'pending',
                    'requested_by'       => auth()->id(),   // null saat Scheduler = aktor sistem
                    'needed_by_date'     => $neededBy ?? now()->addDays($material->lead_time_days ?? 3)->toDateString(),
                ]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                if ($attempts >= 3) throw $e;   // nomor tabrakan -> coba lagi
            }
        }
        return null;
    }

    // ============================================================
    // UC-11: RESERVASI · all-or-nothing per batch, batas U, idempoten
    // ============================================================

    public function reserveOrderStock(\App\Models\Order $order): array
    {
        return DB::transaction(function () use ($order) {
            $order->load('items');
            $out = ['reserved' => [], 'waiting' => [], 'blocked' => []];
            $pbs = app(\App\Services\ProductionBatchService::class);

            foreach ($order->items as $item) {
                $res = $pbs->syncItem($item);

                if (!empty($res['reason'])) {
                    \App\Models\OrderMrpState::updateOrCreate(
                        ['order_id' => $order->id],
                        ['sync_status' => 'blocked', 'blocked_reason' => $res['reason']]
                    );
                    $out['blocked'][] = ['order_item_id' => $item->id, 'reason' => $res['reason']];
                    continue;   // PR-02: tandai, bukan tolak
                }

                foreach ($res['batches'] as $batch) {
                    if ($batch->status === 'cancelled') continue;
                    if ($this->reserveBatch($batch)) $out['reserved'][] = $batch->batch_number;
                    else                             $out['waiting'][]  = $batch->batch_number;
                }
            }

            \App\Models\OrderMrpState::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'sync_status' => empty($out['blocked']) ? 'synced' : 'blocked',
                    'payment_verified_at' => now(), 'last_synced_at' => now(),
                    'needs_reexplode' => false,
                ]
            );

            return $out;
        });
    }

        /** All-or-nothing per batch. Top-up mempertahankan waktu bayar ASLI (UC-23). */
    public function reserveBatch(\App\Models\ProductionBatch $batch, ?\Carbon\Carbon $priorityAt = null): bool
    {
        $D = \App\Support\Decimal::class;

        // Batch yang sudah melewati tahap reservasi tidak boleh diikat ulang.
        if (in_array($batch->status, ['in_progress', 'in_production', 'done', 'delivered', 'selesai_parsial', 'cancelled'], true)) {
            return false;
        }
        $reqs = $batch->requirements()->orderBy('material_id')->get();
        if ($reqs->isEmpty()) return false;

        $materials = Material::whereIn('id', $reqs->pluck('material_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $shortage = [];
        foreach ($reqs as $r) {
            $need = $D::sub($r->gross_after_rounding, $r->reserved_quantity);
            if (!$D::isPos($need)) continue;
            $m = $materials[$r->material_id] ?? null;
            if (!$m) { $shortage[$r->material_id] = $need; continue; }
            if ($D::cmp($need, $m->n) > 0) $shortage[$r->material_id] = $D::sub($need, $m->n);
        }

        if (!empty($shortage)) {
            foreach ($reqs as $r) {
                $need = $D::max(0, $D::sub($r->gross_after_rounding, $r->reserved_quantity));
                $m = $materials[$r->material_id] ?? null;
                $free = $m ? $m->n : $D::fmt(0);
                $r->update(['shortage_quantity' => $D::max(0, $D::sub($need, $free))]);
            }
            $batch->update(['readiness_status' => \App\Models\ProductionBatch::READINESS_WAITING]);
            return false;
        }

        foreach ($reqs as $r) {
            $need = $D::sub($r->gross_after_rounding, $r->reserved_quantity);
            if (!$D::isPos($need)) continue;

            $m = $materials[$r->material_id];
            $plan = MaterialBatch::fifoFor($m->id)->first();

            $existing = \App\Models\MaterialReservation::where('production_batch_id', $batch->id)
                ->where('material_id', $r->material_id)->active()->first();

            if ($existing) {
                $existing->update(['reserved_quantity' => $D::add($existing->reserved_quantity, $need)]);
            } else {
                \App\Models\MaterialReservation::create([
                    'production_batch_id' => $batch->id, 'material_id' => $m->id,
                    'material_batch_id' => $plan?->id, 'reserved_quantity' => $need,
                    'status' => 'active', 'reserved_at' => $priorityAt ?? now(),
                ]);
            }

            $m->forceFill(['stock_reserved' => $D::add($m->stock_reserved, $need)])->save();
            $r->update(['reserved_quantity' => $r->gross_after_rounding, 'shortage_quantity' => $D::fmt(0)]);

            $this->writeMovement($m, 'reserve', 'reservation', $need, [
                'production_batch_id' => $batch->id, 'material_batch_id' => $plan?->id,
                'idempotency_key' => 'reserve:' . $batch->id . ':' . $m->id . ':' . $need,
                'reference_type' => 'ProductionBatch', 'reference_id' => $batch->id,
                'notes' => 'Reservasi batch ' . $batch->batch_number,
            ]);
            $m->refresh();
        }

        $batch->update(['readiness_status' => \App\Models\ProductionBatch::READINESS_READY]);
        return true;
    }

    /** UC-11/UC-17: lepas reservasi TERCATAT, dari waktu bayar TERBARU dulu. */
    public function releaseOrderStock(\App\Models\Order $order): void
    {
        DB::transaction(function () use ($order) {
            $D = \App\Support\Decimal::class;
            $batchIds = \App\Models\ProductionBatch::whereIn('order_item_id', $order->items()->pluck('id'))->pluck('id');
            if ($batchIds->isEmpty()) return;

            $reservations = \App\Models\MaterialReservation::whereIn('production_batch_id', $batchIds)
                ->active()->orderByDesc('reserved_at')->orderByDesc('id')->get();
            if ($reservations->isEmpty()) return;

            $materials = Material::whereIn('id', $reservations->pluck('material_id')->unique())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($reservations as $res) {
                $m = $materials[$res->material_id] ?? null;
                if (!$m) continue;
                $qty = $D::of($res->reserved_quantity);   // angka TERCATAT, bukan hitung ulang BOM

                $m->forceFill(['stock_reserved' => $D::max(0, $D::sub($m->stock_reserved, $qty))])->save();

                $req = \App\Models\BatchMaterialRequirement::where('production_batch_id', $res->production_batch_id)
                    ->where('material_id', $res->material_id)->first();
                $req?->update(['reserved_quantity' => $D::max(0, $D::sub($req->reserved_quantity, $qty))]);

                $res->update(['status' => 'released']);

                $this->writeMovement($m, 'release', 'reservation_release', $qty, [
                    'production_batch_id' => $res->production_batch_id,
                    'idempotency_key'     => 'release:' . $res->id,
                    'reference_type'      => 'ProductionBatch',
                    'reference_id'        => $res->production_batch_id,
                    'notes'               => 'Lepas reservasi batch #' . $res->production_batch_id,
                ]);

                $m->refresh();
            }

            \App\Models\ProductionBatch::whereIn('id', $batchIds)
                ->update(['readiness_status' => \App\Models\ProductionBatch::READINESS_WAITING]);
        });
    }

        /** Penulis mutasi tunggal: idempoten + balance_after (I8). */
    private function writeMovement(Material $m, string $type, string $subType, string $qty, array $extra = []): ?MaterialMovement
    {
        $key = $extra['idempotency_key'] ?? null;
        if ($key) {
            $found = MaterialMovement::where('idempotency_key', $key)->first();
            if ($found) return $found;
        }

        return MaterialMovement::create(array_merge([
            'material_id'   => $m->id,
            'user_id'       => auth()->id(),
            'movement_type' => $type,
            'sub_type'      => $subType,
            'quantity'      => $qty,
            'unit'          => $m->unit ?? 'm2',
            'unit_cost'     => 0,
            'total_cost'    => 0,
            'balance_after' => $m->stock,
            'movement_date' => now(),
        ], $extra));
    }

        /** Penulis mutasi penyesuaian/pelepasan dengan tanda benar + balance_after. */
    public function recordAdjustment(Material $m, string $signedQty, string|int|float $unitCost, array $extra = []): ?MaterialMovement
    {
        $D = \App\Support\Decimal::class;
        $type = $extra['movement_type'] ?? 'adjustment';
        $qty  = $extra['quantity'] ?? $D::of($signedQty);
        $abs  = $D::cmp($qty, 0) < 0 ? $D::mul($qty, -1) : $D::of($qty);
        $sub  = $extra['sub_type'] ?? ($D::cmp($signedQty, 0) < 0 ? 'decrease' : 'increase');

        unset($extra['movement_type'], $extra['sub_type'], $extra['quantity']);

        return $this->writeMovement($m, $type, $sub, $abs, array_merge([
            'unit_cost'     => $unitCost,
            'total_cost'    => $D::mul($abs, $unitCost),
            'balance_after' => $m->stock,
        ], $extra));
    }
}
