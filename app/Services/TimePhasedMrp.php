<?php

namespace App\Services;

use App\Models\Material;
use App\Models\SystemParameter;
use App\Support\Decimal as D;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * T-1: Catatan MRP bertahap waktu, bucket HARIAN.
 * LAPORAN BACA-SAJA (S2) — tidak pernah menerbitkan PR; pemicu PR tetap UC-12.
 */
class TimePhasedMrp
{
    /** T-12: cakrawala 7..60 hari, bawaan 14. */
    public function horizonDays(): int
    {
        return max(7, min(60, SystemParameter::int('mrp_horizon_days', 14)));
    }

    public function build(Material $material, ?int $horizon = null): array
    {
        $days  = $horizon !== null ? max(7, min(60, $horizon)) : $this->horizonDays();
        $today = now()->startOfDay();
        $lead  = (int) ($material->lead_time_days ?? 0);
        $ss    = D::of($material->safety_stock);

        // Saldo awal = U hari ini, TERMASUK yang sudah terikat pesanan (bukan N)
        $opening = $material->u;

        $gross     = $this->grossByDate($material->id, $today, $days);
        $scheduled = $this->scheduledByDate($material->id, $today, $days, $lead);

        $buckets = [];
        $prev    = $opening;

        for ($i = 0; $i < $days; $i++) {
            $date = $today->copy()->addDays($i)->toDateString();
            $k = $gross['dates'][$date] ?? D::fmt(0);
            $s = $scheduled['dates'][$date] ?? D::fmt(0);

            $before  = D::sub(D::add($prev, $s), $k);
            $net     = D::max(0, D::sub($ss, $before));
            $planned = D::isPos($net) ? $material->applyLotSizing($net) : D::fmt(0);
            $after   = D::add($before, $planned);

            $buckets[] = [
                'date'               => $date,
                'day_index'          => $i,
                'gross'              => $k,
                'scheduled'          => $s,
                'before'             => $before,
                'net'                => $net,
                'planned'            => $planned,
                'after'              => $after,
                'release_by'         => D::isPos($planned) ? Carbon::parse($date)->subDays($lead)->toDateString() : null,
                'projected_shortage' => D::isNeg($before),
                'has_overdue'        => $i === 0 && ($gross['overdue'] || $scheduled['overdue']),
            ];

            $prev = $after;
        }

        return [
            'material_id'     => $material->id,
            'material_name'   => $material->name,
            'unit'            => $material->unit ?? 'm2',
            'horizon_days'    => $days,
            'opening_usable'  => $opening,
            'safety_stock'    => $ss,
            'lead_time_days'  => $lead,
            'buckets'         => $buckets,
            'read_only'       => true,
        ];
    }

    /** Kebutuhan kotor = sisa kebutuhan SEMUA batch aktif (terikat + menunggu). */
    private function grossByDate(int $materialId, Carbon $today, int $days): array
    {
        $start = $today->toDateString();
        $end   = $today->copy()->addDays($days - 1)->toDateString();
        $dates = []; $overdue = false;

        $rows = DB::table('batch_material_requirements as r')
            ->join('production_batches as b', 'b.id', '=', 'r.production_batch_id')
            ->where('r.material_id', $materialId)
            ->whereNotIn('b.status', ['cancelled', 'done'])
            ->select('r.gross_after_rounding', 'r.issued_quantity', 'b.needed_by_date')
            ->get();

        foreach ($rows as $r) {
            // Sisa yang masih harus dipenuhi; yang sudah diambil sudah keluar dari S
            $need = D::max(0, D::sub($r->gross_after_rounding, $r->issued_quantity));
            if (!D::isPos($need)) continue;

            $date = $r->needed_by_date ?: $start;
            if ($date < $start) { $date = $start; $overdue = true; }   // lewat tenggat -> bucket hari ini
            if ($date > $end) continue;

            $dates[$date] = D::add($dates[$date] ?? 0, $need);
        }

        return ['dates' => $dates, 'overdue' => $overdue];
    }

    /** Terjadwal HANYA dari PR approved & partially_received, bukan pending. */
    private function scheduledByDate(int $materialId, Carbon $today, int $days, int $lead): array
    {
        $start = $today->toDateString();
        $end   = $today->copy()->addDays($days - 1)->toDateString();
        $dates = []; $overdue = false;

        $prs = \App\Models\PurchaseRequest::where('material_id', $materialId)
            ->whereIn('status', ['approved', 'partially_received'])->get();

        foreach ($prs as $pr) {
            $target = $pr->approved_quantity ?? $pr->requested_quantity;
            $remain = D::max(0, D::sub($target, $pr->received_quantity));
            if (!D::isPos($remain)) continue;

            $date = $pr->estimated_arrival_date?->toDateString()
                ?? ($pr->approved_at ? $pr->approved_at->copy()->addDays($lead)->toDateString() : $start);
            if ($date < $start) { $date = $start; $overdue = true; }
            if ($date > $end) continue;

            $dates[$date] = D::add($dates[$date] ?? 0, $remain);
        }

        return ['dates' => $dates, 'overdue' => $overdue];
    }
}