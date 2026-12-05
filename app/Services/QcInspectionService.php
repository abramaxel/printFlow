<?php

namespace App\Services;

use App\Models\{ProductionBatch, QcInspection, BatchMaterialRequirement, MaterialReservation, OrderMrpState, SystemParameter};
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;

/** UC-23: QC & cetak ulang. I5 dijaga; cetak ulang lewat reservasi UC-11 dengan waktu bayar ASLI. */
class QcInspectionService
{
    public function inspect(
        ProductionBatch $batch,
        string|int|float $inspected,
        string|int|float $passed,
        string|int|float $defect,
        ?string $evidence = null,
        ?string $notes = null,
        bool $isCorrection = false,
        ?int $correctsId = null
    ): array {
        return DB::transaction(function () use ($batch, $inspected, $passed, $defect, $evidence, $notes, $isCorrection, $correctsId) {
            $batch = ProductionBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            $ins = D::of($inspected); $pas = D::of($passed); $def = D::of($defect);

            if (D::isNeg($pas) || D::isNeg($def)) throw new \InvalidArgumentException('Lulus/cacat tidak boleh negatif.');
            if (D::cmp(D::add($pas, $def), $ins) !== 0) {
                throw new \InvalidArgumentException('lulus + cacat harus sama dengan kuantitas diperiksa.');
            }

            // Satu siklus memeriksa SELURUH unit yang belum lulus -> I5 terjaga
            $remaining = D::sub($batch->quantity, $batch->qc_passed_quantity);
            if (D::cmp($ins, $remaining) !== 0) {
                throw new \InvalidArgumentException("Kuantitas diperiksa harus {$remaining} (sisa unit yang belum lulus).");
            }

            $newPassed = D::add($batch->qc_passed_quantity, $pas);
            $cycle = (int) $batch->rework_cycle + 1;

            $row = QcInspection::create([
                'production_batch_id' => $batch->id,
                'cycle_number' => $cycle,
                'inspected_quantity' => $ins,
                'passed_quantity' => $pas,
                'defect_quantity' => $def,
                'evidence_file' => $evidence,
                'inspected_by' => auth()->id(),
                'is_correction' => $isCorrection,
                'corrects_id' => $correctsId,
                'notes' => $notes,
            ]);

            $batch->forceFill([
                'qc_passed_quantity' => $newPassed,
                'qc_defect_pending' => $def,
                'rework_cycle' => $cycle,
                'status' => D::isPos($def) ? 'rework' : 'done',
                'finished_at' => D::isPos($def) ? null : now(),
            ])->save();

            // I5: lulus kumulatif + cacat tertunda = kuantitas batch
            if (D::cmp(D::add($newPassed, $def), $batch->quantity) !== 0) {
                throw new \RuntimeException('I5 dilanggar: lulus kumulatif + cacat tertunda != kuantitas batch.');
            }

            $ownerDecision = false; $rework = null;
            if (D::isPos($def)) {
                $maxCycles = SystemParameter::int('max_rework_cycles', 3);
                if ($cycle >= $maxCycles) {
                    $ownerDecision = true;              // keputusan Owner, BUKAN berhenti paksa
                    $batch->update(['status' => 'owner_decision']);
                } else {
                    $rework = $this->reserveRework($batch, $def);
                }
            }

            return [
                'inspection_id' => $row->id, 'cycle' => $cycle,
                'passed_total' => $newPassed, 'defect_pending' => $def,
                'rework_reserved' => $rework, 'owner_decision' => $ownerDecision,
            ];
        });
    }

    /** Cetak ulang sebesar cacat; reservasi memakai waktu bayar ASLI pesanan. */
    private function reserveRework(ProductionBatch $batch, string $defect): bool
    {
        $item = $batch->orderItem;
        $bom  = $batch->bom;
        $pbs  = app(\App\Services\ProductionBatchService::class);

        $areaRework = D::mul($pbs->areaPerUnit($item), $defect);
        $qtyInt = (int) bcadd($defect, '0', 0);

        foreach ($bom->items as $bi) {
            $r = $bi->calculateRequirement($areaRework, $qtyInt);
            $req = BatchMaterialRequirement::where('production_batch_id', $batch->id)
                ->where('material_id', $bi->material_id)->first();
            if (!$req) continue;
            $req->update([
                'gross_before_rounding' => D::add($req->gross_before_rounding, $r['gross_before_rounding']),
                'gross_after_rounding'  => D::add($req->gross_after_rounding, $r['gross_after_rounding']),
            ]);
        }

        // Waktu bayar ASLI: dari status sinkronisasi, atau reservasi pertama batch ini
        $origAt = OrderMrpState::where('order_id', $item->order_id)->value('payment_verified_at')
            ?? MaterialReservation::where('production_batch_id', $batch->id)->min('reserved_at')
            ?? now();

        return app(\App\Services\MrpEngine::class)->reserveBatch($batch, \Carbon\Carbon::parse($origAt));
    }
}