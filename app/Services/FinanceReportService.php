<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;

class FinanceReportService
{
    /** Baca-saja. Kas = pembayaran terverifikasi; piutang = invoice aktif bersisa. */
    public function build(?string $from = null, ?string $to = null): array
    {
        $from = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $to   = $to   ? Carbon::parse($to)->endOfDay()   : now()->endOfDay();
        $today = now()->startOfDay();

        // ---- A1: Penerimaan Kas ----
        $cash = Payment::where('status', 'verified')
            ->whereBetween('verified_at', [$from, $to])
            ->get();

        $byMethod = $cash->groupBy(fn($p) => $p->payment_method ?: 'lainnya')
            ->map(fn($g) => ['count' => $g->count(), 'total' => round((float) $g->sum('amount'), 2)])
            ->sortDesc();

        // ---- A2: Piutang & Aging ----
        $open = Invoice::with('order.user')
            ->whereNull('cancelled_at')
            ->where('status', '!=', 'cancelled')
            ->get()
            ->map(function ($inv) use ($today) {
                $sisa = round((float) $inv->total_amount - (float) $inv->total_paid, 2);
                if ($sisa <= 0.009) return null;
                $due = $inv->due_date ? Carbon::parse($inv->due_date)->startOfDay() : $today;
                $overdue = (int) $due->diffInDays($today, false); // positif = lewat
                $bucket = $overdue <= 0 ? 'current' : ($overdue <= 30 ? 'b1_30' : ($overdue <= 60 ? 'b31_60' : ($overdue <= 90 ? 'b61_90' : 'b90')));
                return [
                    'invoice_id' => $inv->id,
                    'customer'   => $inv->order?->user?->name ?? 'Tanpa nama',
                    'user_id'    => $inv->order?->user_id,
                    'total'      => (float) $inv->total_amount,
                    'paid'       => (float) $inv->total_paid,
                    'sisa'       => $sisa,
                    'due_date'   => $inv->due_date?->toDateString(),
                    'overdue'    => max(0, $overdue),
                    'bucket'     => $bucket,
                ];
            })
            ->filter()
            ->values();

        $labels = ['current'=>'Belum jatuh tempo','b1_30'=>'1–30 hari','b31_60'=>'31–60 hari','b61_90'=>'61–90 hari','b90'=>'> 90 hari'];
        $aging = [];
        foreach ($labels as $key => $label) {
            $g = $open->where('bucket', $key);
            $aging[] = ['key'=>$key, 'label'=>$label, 'count'=>$g->count(), 'total'=>round((float) $g->sum('sisa'), 2)];
        }

        $perCustomer = $open->groupBy('user_id')->map(function ($g) {
            $row = ['customer' => $g->first()['customer'], 'total' => round((float) $g->sum('sisa'), 2)];
            foreach (['current','b1_30','b31_60','b61_90','b90'] as $b) {
                $row[$b] = round((float) $g->where('bucket', $b)->sum('sisa'), 2);
            }
            return $row;
        })->sortByDesc('total')->values();

        return [
            'generated_at' => now(),
            'from' => $from->toDateString(),
            'to'   => $to->toDateString(),
            'cash' => [
                'total' => round((float) $cash->sum('amount'), 2),
                'count' => $cash->count(),
                'by_method' => $byMethod,
            ],
            'receivables' => [
                'total' => round((float) $open->sum('sisa'), 2),
                'count' => $open->count(),
                'aging' => $aging,
                'per_customer' => $perCustomer,
                'lines' => $open->sortByDesc('sisa')->values(),
            ],
        ];
    }
}