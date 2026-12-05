<?php

namespace App\Services;

use App\Models\Material;
use App\Models\MaterialStatusSnapshot;
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;

/** T-9: penyegar cuplikan dasbor. Sumber angka = baris HIDUP, bukan cuplikan lama. */
class MaterialSnapshotService
{
    public function refreshOne(Material $m): MaterialStatusSnapshot
    {
        $val = $this->valuation($m);

        return MaterialStatusSnapshot::updateOrCreate(
            ['material_id' => $m->id],
            [
                'computed_at'     => now(),
                's' => $m->s, 'b' => $m->b, 'u' => $m->u, 'r' => $m->r, 'n' => $m->n,
                'rop_star'        => $m->calculateRop(),
                'status'          => $m->stock_status,
                'urgency'         => $m->procurement_urgency,
                'valuation'       => $val['value'],
                'qualifiers_json' => $this->qualifiers($m) + ['price_effect' => $val['price_effect']],
            ]
        );
    }

    public function refreshAll(): int
    {
        $n = 0;
        foreach (Material::where('is_active', true)->orderBy('id')->get() as $m) {
            $this->refreshOne($m); $n++;
        }
        return $n;
    }

    /** Valuasi: batch -> SUM(remaining x unit_cost); non-batch -> S x harga beli terkini. */
    public function valuation(Material $m): array
    {
        if ($m->is_batch_tracked) {
            $value = DB::table('material_batches')->where('material_id', $m->id)
                ->selectRaw('COALESCE(SUM(remaining_quantity * unit_cost), 0) as v')->value('v');
        } else {
            $value = D::mul($m->s, $m->purchase_price);
        }

        // Selisih terhadap akumulasi nilai mutasi = efek perubahan harga (keterangan)
        $movementNet = DB::table('material_movements')->where('material_id', $m->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN movement_type='in' THEN total_cost WHEN movement_type='out' THEN -total_cost ELSE 0 END), 0) as v")
            ->value('v');

        return ['value' => D::of($value), 'price_effect' => D::sub($value, $movementNet)];
    }

    /** Kualifikasi BUKAN status (Bagian 6). */
    public function qualifiers(Material $m): array
    {
        $max = D::of($m->maximum_stock);
        $rop = $m->calculateRop();

        return [
            'no_safety_stock'    => !D::isPos($m->safety_stock),
            'no_minimum'         => !D::isPos($m->minimum_stock),
            'no_maximum'         => !D::isPos($max),
            'max_below_rop'      => D::isPos($max) && D::cmp($max, $rop) < 0,
            'physical_above_max' => D::isPos($max) && D::cmp($m->s, $max) > 0,
            'partially_blocked'  => DB::table('material_batches')->where('material_id', $m->id)
                                        ->where('status', 'blocked')->where('remaining_quantity', '>', 0)->exists(),
            'opname_frozen'      => $m->opname_locked_at !== null,
            'no_purchase_price'  => !D::isPos($m->purchase_price),
        ];
    }
}