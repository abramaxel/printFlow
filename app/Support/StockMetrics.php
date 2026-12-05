<?php

namespace App\Support;

use App\Models\Material;
use App\Models\SystemParameter;
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Metrik stok massal (baca-saja). Rumus identik dengan model Material:
 * S, B, U = S-B, R, N = U-R; d_rata dari 4 sub-tipe sah; ROP* = max(d*L+SS, min).
 */
class StockMetrics
{
    public static function forMaterials($materials): array
    {
        $ids = collect($materials)->pluck('id')->map(fn($x) => (int) $x)->all();
        if (empty($ids)) return [];

        $today = now()->toDateString();
        $days = max(1, SystemParameter::int('usage_observation_days', 30));
        $since = now()->subDays($days)->startOfDay();

        $blocked = [];
        if (Schema::hasTable('material_batches')) {
            foreach (DB::table('material_batches')->whereIn('material_id', $ids)
                ->selectRaw("material_id, COALESCE(SUM(CASE WHEN status='expired' OR (expiry_date IS NOT NULL AND expiry_date < ?) THEN remaining_quantity ELSE 0 END),0) as b", [$today])
                ->groupBy('material_id')->get() as $r) {
                $blocked[(int) $r->material_id] = (float) $r->b;
            }
        }

        $usage = [];
        foreach (DB::table('material_movements')->whereIn('material_id', $ids)
            ->where('movement_type', 'out')
            ->whereIn('sub_type', Material::USAGE_SUBTYPES)
            ->where('movement_date', '>=', $since)
            ->selectRaw('material_id, COALESCE(SUM(quantity),0) as q')
            ->groupBy('material_id')->get() as $r) {
            $usage[(int) $r->material_id] = (float) $r->q;
        }

        $shortage = [];
        if (Schema::hasTable('batch_material_requirements')) {
            foreach (DB::table('batch_material_requirements')->whereIn('material_id', $ids)
                ->selectRaw('material_id, COALESCE(SUM(shortage_quantity),0) as s')
                ->groupBy('material_id')->get() as $r) {
                $shortage[(int) $r->material_id] = (float) $r->s;
            }
        }

        $scheduled = [];
        foreach (DB::table('purchase_requests')->whereIn('material_id', $ids)
            ->whereIn('status', ['approved', 'partially_received'])
            ->selectRaw('material_id, COALESCE(SUM(GREATEST(0, COALESCE(approved_quantity, requested_quantity) - COALESCE(received_quantity,0))),0) as s')
            ->groupBy('material_id')->get() as $r) {
            $scheduled[(int) $r->material_id] = (float) $r->s;
        }

        $out = [];
        foreach ($materials as $m) {
            $id = (int) $m->id;

            $s = D::of($m->stock);
            $b = $m->is_batch_tracked ? D::of($blocked[$id] ?? 0) : D::of(0);
            $u = D::max(0, D::sub($s, $b));
            $r = D::of($m->stock_reserved);
            $n = D::sub($u, $r);

            $avg = D::div($usage[$id] ?? 0, $days);
            $ss = D::of($m->safety_stock);
            $min = D::of($m->minimum_stock);
            $max = D::of($m->maximum_stock);
            $rop = D::max(D::add(D::mul($avg, (int) ($m->lead_time_days ?? 0)), $ss), $min);

            $status = D::cmp($n, $ss) <= 0 ? 'mendesak'
                : (D::cmp($n, $rop) <= 0 ? 'peringatan'
                : (D::isPos($max) && D::cmp($n, $max) > 0 ? 'berlebih' : 'aman'));

            $short = D::of($shortage[$id] ?? 0);
            $sched = D::of($scheduled[$id] ?? 0);

            $out[$id] = [
                's' => (float) $s, 'b' => (float) $b, 'u' => (float) $u,
                'r' => (float) $r, 'n' => (float) $n,
                'avg' => (float) $avg, 'rop' => (float) $rop,
                'ss' => (float) $ss, 'min' => (float) $min, 'max' => (float) $max,
                'status' => $status,
                'urgency' => (D::isPos($short) || D::isZero($n)) ? 'critical'
                    : (in_array($status, ['mendesak', 'peringatan'], true) ? 'warning' : 'normal'),
                'shortage' => (float) $short,
                'scheduled' => (float) $sched,
                'net_shortage' => (float) D::max(0, D::sub(D::sub($short, $n), $sched)),
            ];
        }

        return $out;
    }
}