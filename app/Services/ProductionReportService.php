<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProductionReportService
{
    /** Baca-saja. Selesai = finished_at terisi. Deadline = needed_by_date. */
    public function build(?string $from = null, ?string $to = null): array
    {
        $from = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $to   = $to   ? Carbon::parse($to)->endOfDay()   : now()->endOfDay();

        $finished = DB::table('production_batches as pb')
            ->join('order_items as oi', 'oi.id', '=', 'pb.order_item_id')
            ->leftJoin('services as s', 's.id', '=', 'oi.service_id')
            ->whereNotNull('pb.finished_at')
            ->whereBetween('pb.finished_at', [$from, $to])
            ->select('pb.id', 'pb.batch_number', 'pb.quantity', 'pb.needed_by_date', 'pb.finished_at', 'pb.status', 'oi.area_m2', 's.name as service')
            ->get();

        $rows = $finished->map(function ($b) {
            $due = $b->needed_by_date ? Carbon::parse($b->needed_by_date)->endOfDay() : null;
            $fin = Carbon::parse($b->finished_at);
            $late = $due ? max(0, (int) round($due->copy()->startOfDay()->diffInDays($fin->copy()->startOfDay(), false))) : 0;
            return [
                'batch' => $b->batch_number, 'service' => $b->service ?? '-',
                'qty' => (float) $b->quantity, 'm2' => round((float) $b->area_m2 * (float) $b->quantity, 4),
                'due' => $due?->toDateString(), 'finished' => $fin->toDateString(),
                'on_time' => $due ? $fin->lte($due) : true, 'late_days' => $late, 'status' => $b->status,
            ];
        })->values();

        $perService = $rows->groupBy('service')->map(fn($g) => [
            'name' => $g->first()['service'], 'batch' => $g->count(),
            'qty' => round((float) $g->sum('qty'), 4), 'm2' => round((float) $g->sum('m2'), 4),
        ])->sortByDesc('m2')->values();

        $late = $rows->where('on_time', false);
        $onTime = $rows->where('on_time', true);

        return [
            'generated_at' => now(), 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'output' => [
                'batch' => $rows->count(),
                'qty' => round((float) $rows->sum('qty'), 4),
                'm2' => round((float) $rows->sum('m2'), 4),
                'per_service' => $perService,
                'rows' => $rows->sortByDesc('finished')->values(),
            ],
            'deadline' => [
                'on_time' => $onTime->count(),
                'late' => $late->count(),
                'avg_late' => $late->count() ? round((float) $late->avg('late_days'), 1) : 0.0,
                'max_late' => (int) $late->max('late_days'),
                'pct_on_time' => $rows->count() ? round($onTime->count() / $rows->count() * 100, 1) : 0.0,
                'late_rows' => $late->sortByDesc('late_days')->values(),
            ],
        ];
    }
}