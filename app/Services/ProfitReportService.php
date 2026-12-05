<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfitReportService
{
    /** Baca-saja. Margin = jual - biaya bahan aktual. Bukan laba bersih. */
    public function build(?string $from = null, ?string $to = null): array
    {
        $from = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $to   = $to   ? Carbon::parse($to)->endOfDay()   : now()->endOfDay();

        $orders = Order::with(['user', 'items'])->whereBetween('created_at', [$from, $to])->get();

        $margin = $orders->map(function ($o) {
            $jual  = round((float) $o->items->sum('final_subtotal'), 2);
            $biaya = round((float) DB::table('production_batches as pb')
                ->join('order_items as oi', 'oi.id', '=', 'pb.order_item_id')
                ->where('oi.order_id', $o->id)->sum('pb.actual_material_cost'), 2);
            $m = round($jual - $biaya, 2);
            return [
                'order_id' => $o->id, 'invoice' => $o->invoice_number,
                'customer' => $o->user?->name ?? '-', 'status' => $o->status,
                'jual' => $jual, 'biaya' => $biaya, 'margin' => $m,
                'pct' => $jual > 0 ? round($m / $jual * 100, 1) : 0.0,
                'has_cost' => $biaya > 0,
            ];
        })->sortBy('pct')->values();

        $items = OrderItem::with(['order.user', 'service'])
            ->whereHas('order', fn($q) => $q->whereBetween('created_at', [$from, $to]))->get();

        $totalJual = round((float) $items->sum('final_subtotal'), 2);
        $totalDisc = round((float) $items->sum('discount'), 2);
        $discCount = $items->filter(fn($i) => (float) $i->discount > 0)->count();

        $names = User::pluck('name', 'id');
        $hasCreatedBy = Schema::hasColumn('orders', 'created_by');

        $perCustomer = $items->groupBy(fn($i) => $i->order?->user_id)
            ->map(fn($g) => [
                'name' => $names[$g->first()->order?->user_id] ?? '-',
                'jual' => round((float) $g->sum('final_subtotal'), 2),
                'diskon' => round((float) $g->sum('discount'), 2),
                'count' => $g->filter(fn($i) => (float) $i->discount > 0)->count(),
            ])->sortByDesc('diskon')->values();

        $perService = $items->groupBy('service_id')
            ->map(fn($g) => [
                'name' => $g->first()->service?->name ?? '-',
                'jual' => round((float) $g->sum('final_subtotal'), 2),
                'diskon' => round((float) $g->sum('discount'), 2),
                'count' => $g->filter(fn($i) => (float) $i->discount > 0)->count(),
            ])->sortByDesc('diskon')->values();

        $perCs = $hasCreatedBy
            ? $items->groupBy(fn($i) => $i->order?->created_by)
                ->map(fn($g) => [
                    'name' => $names[$g->first()->order?->created_by] ?? 'Sistem',
                    'jual' => round((float) $g->sum('final_subtotal'), 2),
                    'diskon' => round((float) $g->sum('discount'), 2),
                    'count' => $g->filter(fn($i) => (float) $i->discount > 0)->count(),
                ])->sortByDesc('diskon')->values()
            : collect();

        return [
            'generated_at' => now(), 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'margin' => [
                'rows' => $margin,
                'total_jual' => round((float) $margin->sum('jual'), 2),
                'total_biaya' => round((float) $margin->sum('biaya'), 2),
                'total_margin' => round((float) $margin->sum('margin'), 2),
                'no_cost_count' => $margin->where('has_cost', false)->count(),
            ],
            'discount' => [
                'total_jual' => $totalJual, 'total' => $totalDisc, 'count' => $discCount,
                'pct' => $totalJual > 0 ? round($totalDisc / $totalJual * 100, 2) : 0.0,
                'per_customer' => $perCustomer, 'per_service' => $perService,
                'per_cs' => $perCs, 'has_cs' => $hasCreatedBy,
            ],
        ];
    }
}