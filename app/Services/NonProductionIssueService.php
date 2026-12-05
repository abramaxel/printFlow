<?php

namespace App\Services;

use App\Models\{Material, MaterialBatch, NonProductionIssue};
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;

/** UC-25: pengeluaran non-produksi. Tanpa pembukuan refund. */
class NonProductionIssueService
{
    public function issue(
        string $type,
        Material $material,
        string|int|float $qty,
        string $reason,
        ?int $batchId = null,
        ?string $evidence = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $idempotencyKey = null
    ): array {
        if (!array_key_exists($type, NonProductionIssue::TYPES)) {
            throw new \InvalidArgumentException("Jenis pengeluaran tidak dikenal: {$type}");
        }
        if (trim($reason) === '') throw new \InvalidArgumentException('Alasan wajib diisi (PR-05).');

        return DB::transaction(function () use ($type, $material, $qty, $reason, $batchId, $evidence, $referenceType, $referenceId, $idempotencyKey) {
            $q = D::of($qty);
            if (!D::isPos($q)) throw new \InvalidArgumentException('Kuantitas harus lebih dari nol.');

            $key = $idempotencyKey ?? ('npi:' . $type . ':' . $material->id . ':' . $q);
            $found = NonProductionIssue::where('idempotency_key', $key)->first();
            if ($found) return ['idempotent' => true, 'quantity' => D::fmt($found->quantity)];

            $m = Material::whereKey($material->id)->lockForUpdate()->firstOrFail();
            $batch = null;

            if ($m->is_batch_tracked) {
                if (!$batchId) throw new \InvalidArgumentException('Bahan dilacak batch: batch asal wajib dipilih.');
                $batch = MaterialBatch::whereKey($batchId)->lockForUpdate()->firstOrFail();

                // Retur & pengeluaran dibatasi SISA BATCH yang belum terpakai
                if (D::cmp($q, $batch->remaining_quantity) > 0) {
                    throw new \RuntimeException("Melebihi sisa batch: tersedia {$batch->remaining_quantity}, diminta {$q}.");
                }

                // Contoh cetak & uji mesin TIDAK boleh batch kedaluwarsa/terblokir
                if (in_array($type, ['sample_print', 'machine_test'], true)) {
                    if (in_array($batch->status, ['expired', 'blocked'], true) || $batch->isExpired()) {
                        throw new \RuntimeException('Contoh cetak / uji mesin tidak boleh memakai batch kedaluwarsa atau terblokir.');
                    }
                }
            }

            $newStock = D::sub($m->stock, $q);
            if (D::isNeg($newStock)) throw new \RuntimeException('Pengeluaran membuat saldo negatif (I2).');

            $cost = $batch ? D::of($batch->unit_cost) : D::of($m->purchase_price);

            if ($batch) {
                $left = D::sub($batch->remaining_quantity, $q);
                $batch->forceFill([
                    'remaining_quantity' => $left,
                    'status' => D::isZero($left) && $batch->status !== 'expired' ? 'depleted' : $batch->status,
                ])->save();
            }

            $m->forceFill(['stock' => $newStock])->save();

            $row = NonProductionIssue::create([
                'issue_type' => $type, 'material_id' => $m->id, 'material_batch_id' => $batch?->id,
                'quantity' => $q, 'unit' => $m->unit ?? 'm2',
                'unit_cost' => $cost, 'total_cost' => D::mul($q, $cost),
                'reason' => $reason, 'reference_type' => $referenceType, 'reference_id' => $referenceId,
                'evidence_file' => $evidence, 'issued_by' => auth()->id(),
                'idempotency_key' => $key, 'issued_at' => now(),
            ]);

            app(\App\Services\MrpEngine::class)->recordAdjustment($m, D::mul($q, -1), $cost, [
                'movement_type' => 'out', 'sub_type' => $type, 'quantity' => $q,
                'material_batch_id' => $batch?->id, 'batch_number' => $batch?->batch_number,
                'reference_type' => 'NonProductionIssue', 'reference_id' => $row->id,
                'idempotency_key' => 'mm-npi:' . $key,
                'notes' => NonProductionIssue::TYPES[$type] . ': ' . $reason,
            ]);

            return ['idempotent' => false, 'quantity' => D::fmt($q), 'stock_after' => $newStock, 'issue_id' => $row->id];
        });
    }
}