<?php
namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\{DB,Schema};
use Carbon\Carbon;

class RevenueTimeline extends Component
{
    public string $weekStart = '';
    public string $selectedDate = '';

    public function mount(): void
    {
        $this->weekStart = Carbon::now()->startOfWeek()->toDateString();
        $this->selectedDate = Carbon::today()->toDateString();
    }

    public function prevWeek(): void { $this->weekStart = Carbon::parse($this->weekStart)->subWeek()->toDateString(); }
    public function nextWeek(): void { $this->weekStart = Carbon::parse($this->weekStart)->addWeek()->toDateString(); }
    public function thisWeek(): void { $this->weekStart = Carbon::now()->startOfWeek()->toDateString(); $this->selectedDate = Carbon::today()->toDateString(); }
    public function selectDay(string $d): void { $this->selectedDate = $d; }

    private function source(): array
    {
        if (Schema::hasTable('payments') && Schema::hasColumn('payments','amount')) {
            $date = Schema::hasColumn('payments','verified_at') ? 'verified_at' : 'created_at';
            return ['payments', $date, Schema::hasColumn('payments','status'), 'amount'];
        }
        $col = Schema::hasColumn('orders','grand_total') ? 'grand_total' : (Schema::hasColumn('orders','total') ? 'total' : 'total_amount');
        return ['orders', 'created_at', false, $col];
    }

    public function render()
    {
        [$table, $dateCol, $hasStatus, $amountCol] = $this->source();

        $base = DB::table($table);
        if ($table === 'payments') {
            if (Schema::hasColumn('payments','invoice_id')) {
                $base->leftJoin('invoices','invoices.id','=','payments.invoice_id');
            }
            $base->select("$table.*", 'invoices.invoice_number as inv_number');
            if ($hasStatus) $base->where("$table.status",'verified');
        } else {
            $base->select("$table.*", "$table.invoice_number as inv_number")->where("$table.status",'!=','cancelled');
        }

        $start = Carbon::parse($this->weekStart);
        $days = []; $max = 1.0; $weekTotal = 0.0;
        for ($i = 0; $i < 7; $i++) {
            $d = $start->copy()->addDays($i);
            $q = (clone $base)->whereDate("$table.$dateCol", $d->toDateString());
            $rev = (float) (clone $q)->sum("$table.$amountCol");
            $cnt = (clone $q)->count();
            $max = max($max, $rev); $weekTotal += $rev;
            $days[] = [
                'date' => $d->toDateString(),
                'dow' => $d->translatedFormat('D'),
                'dm' => $d->format('d/m'),
                'revenue' => $rev, 'count' => $cnt,
                'today' => $d->isToday(),
            ];
        }

        $detail = (clone $base)->whereDate("$table.$dateCol", $this->selectedDate)
            ->orderByDesc("$table.$dateCol")->limit(60)->get()
            ->map(function ($r) use ($table, $dateCol, $amountCol) {
                $method = $r->payment_method ?? $r->method ?? null;
                return [
                    'time' => !empty($r->{$dateCol}) ? Carbon::parse($r->{$dateCol})->format('H:i') : '·',
                    'number' => $r->inv_number ?? ('#'.$r->id),
                    'method' => $method === 'cash' ? 'Tunai' : ($method ? 'Transfer' : 'Pesanan'),
                    'amount' => (float) ($r->{$amountCol} ?? 0),
                ];
            });

        return view('livewire.revenue-timeline', [
            'days' => $days, 'detail' => $detail, 'max' => $max,
            'weekTotal' => $weekTotal, 'weekAvg' => $weekTotal / 7,
            'weekLabel' => $start->format('d M') . ' – ' . $start->copy()->addDays(6)->format('d M Y'),
            'src' => $table === 'payments' ? 'Pembayaran terverifikasi' : 'Nilai pesanan (fallback)',
        ]);
    }
}
