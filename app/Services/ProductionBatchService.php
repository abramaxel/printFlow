<?php

namespace App\Services;

use App\Models\{OrderItem, ServiceBom, ProductionBatch, BatchMaterialRequirement, Material};
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;

/** UC-22: pecah pemenuhan satu item invoice bila stok kurang. Invoice TETAP SATU. */
class ProductionBatchService
{
    public function bomFor(OrderItem $item): ?ServiceBom
    {
        $bom = ServiceBom::where('service_id', $item->service_id)
            ->where('is_active', true)->orderByDesc('version')->first();
        return ($bom && $bom->items->isNotEmpty()) ? $bom : null;
    }

    public function areaPerUnit(OrderItem $item): string
    {
        return D::div($item->area_m2, max(1, (int) $item->quantity));
    }

    /** Maks unit yang dapat dipenuhi sekarang = MINIMUM antar komponen, dibulatkan KE BAWAH. */
    public function maxFulfillable(OrderItem $item, ServiceBom $bom): int
    {
        $areaUnit = $this->areaPerUnit($item);
        $max = null;

        foreach ($bom->items as $bi) {
            $m = Material::find($bi->material_id);
            if (!$m) return 0;

            $per = $bi->calculateRequirement($areaUnit, 1)['gross_before_rounding'];
            if (!D::isPos($per)) continue;

            $ratio = D::div($m->n, $per);
            $can = D::isNeg($ratio) ? 0 : (int) bcadd($ratio, '0', 0);  // floor tanpa float
            $max = $max === null ? $can : min($max, $can);
        }

        return $max ?? 0;
    }

    /** Pastikan total kuantitas seluruh batch = kuantitas item (I4). Idempoten. */
    public function syncItem(OrderItem $item): array
    {
        return DB::transaction(function () use ($item) {
            $bom = $this->bomFor($item);
            if (!$bom) return ['batches' => [], 'reason' => 'BOM_MISSING_OR_EMPTY'];

            $existing = ProductionBatch::where('order_item_id', $item->id)
                ->where('status', '!=', 'cancelled')->orderBy('id')->get();

            $covered = D::fmt(0);
            foreach ($existing as $b) $covered = D::add($covered, $b->quantity);

            $remaining = D::sub($item->quantity, $covered);
            if (!D::isPos($remaining)) return ['batches' => $existing->all(), 'reason' => null];

            $remainingInt = (int) bcadd($remaining, '0', 0);
            $readyQty = max(0, min($this->maxFulfillable($item, $bom), $remainingInt));
            $waitQty  = $remainingInt - $readyQty;

            $seq = $existing->count();
            $created = [];

            foreach ([$readyQty, $waitQty] as $qty) {
                if ($qty < 1) continue;   // setiap batch baru minimal 1
                $seq++;

                $batch = ProductionBatch::create([
                    'batch_number'     => 'PB-' . $item->id . '-' . $seq,
                    'order_item_id'    => $item->id,
                    'service_bom_id'   => $bom->id,
                    'bom_version'      => $bom->version,
                    'quantity'         => $qty,
                    'status'           => 'pending',
                    'readiness_status' => ProductionBatch::READINESS_WAITING,
                    'needed_by_date'   => $item->order?->deadline_date,
                ]);
                $this->writeRequirements($batch, $item, $bom);
                $created[] = $batch;
            }

            return ['batches' => array_merge($existing->all(), $created), 'reason' => null];
        });
    }

    private function writeRequirements(ProductionBatch $batch, OrderItem $item, ServiceBom $bom): void
    {
        $areaBatch = D::mul($this->areaPerUnit($item), $batch->quantity);
        $qtyInt = (int) bcadd($batch->quantity, '0', 0);

        foreach ($bom->items as $bi) {
            $r = $bi->calculateRequirement($areaBatch, $qtyInt);
            BatchMaterialRequirement::updateOrCreate(
                ['production_batch_id' => $batch->id, 'material_id' => $bi->material_id],
                [
                    'basis_type' => $r['basis_type'], 'q_pesanan' => $r['q_pesanan'],
                    'quantity_per_unit' => $bi->quantity_per_unit,
                    'scrap_percentage' => $bi->scrap_percentage,
                    'gross_before_rounding' => $r['gross_before_rounding'],
                    'gross_after_rounding' => $r['gross_after_rounding'],
                    'unit' => $r['unit'],
                ]
            );
        }
    }
}