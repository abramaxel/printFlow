<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Material;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\PurchaseRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Support\StockMetrics;

#[Layout('components.layouts.admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public string $range = 'month';
    public string $trend = 'revenue';
    public string $checkedAt = '';

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');

        if (!in_array($role, ['owner', 'super_admin', 'admin', 'cs', 'produksi', 'production'], true)) {
            $this->redirect(route('customer.dashboard'));
            return;
        }

        $r = (string) request('range', '');
        if (in_array($r, ['7d', '30d', 'month'], true)) $this->range = $r;

        $this->checkedAt = now()->format('H:i:s');
    }

    public function setRange(string $r): void
    {
        if (in_array($r, ['7d', '30d', 'month'], true)) {
            $this->range = $r;
            $this->checkedAt = now()->format('H:i:s');
        }
    }

    public function setTrend(string $t): void
    {
        if (in_array($t, ['revenue', 'purchase'], true)) $this->trend = $t;
    }

    public function refreshNow(): void
    {
        $this->checkedAt = now()->format('H:i:s');
    }

    public function render()
    {
        return match (true) {
            $this->isProduction() => view('livewire.admin.production-dashboard-shell'),
            $this->isOwner()      => view('livewire.admin.owner-cockpit', $this->cockpit()),
            $this->isCS()         => view('livewire.admin.cs-dashboard', $this->csData()),
            default               => view('livewire.admin.dashboard', [
                'pipeline'       => $this->orderPipeline(),
                'lowStockAlerts' => $this->criticalStockAlerts(),
            ]),
        };
    }

    private function isOwner(): bool
    {
        return in_array((string) (auth()->user()->role ?? ''), ['owner', 'super_admin'], true);
    }

    private function isCS(): bool
    {
        return in_array((string) (auth()->user()->role ?? ''), ['cs', 'admin'], true);
    }

    private function isProduction(): bool
    {
        return in_array((string) (auth()->user()->role ?? ''), ['produksi', 'production'], true);
    }

    private function rangeWindow(): array
    {
        $id = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

        return match ($this->range) {
            '7d'  => [now()->subDays(6)->startOfDay(), now()->endOfDay(), '7 hari terakhir'],
            '30d' => [now()->subDays(29)->startOfDay(), now()->endOfDay(), '30 hari terakhir'],
            default => [now()->startOfMonth(), now()->endOfDay(), $id[(int) now()->format('n')] . ' ' . now()->format('Y')],
        };
    }

    private function priceOf($m): float
    {
        foreach (['purchase_price', 'price_per_m2'] as $k) {
            $v = (float) ($m->{$k} ?? 0);
            if ($v > 0) return $v;
        }
        return 0.0;
    }

    private function prEstimate(): float
    {
        if (!Schema::hasTable('purchase_requests')) return 0.0;
        $cols = Schema::getColumnListing('purchase_requests');
        $qty = null;
        foreach (['quantity', 'qty', 'requested_quantity', 'quantity_requested'] as $c) {
            if (in_array($c, $cols, true)) { $qty = $c; break; }
        }
        if (!$qty) return 0.0;

        $rows = PurchaseRequest::where('status', 'pending')->get();
        $sum = 0.0;
        $mats = Material::whereIn('id', $rows->pluck('material_id')->filter()->unique())->get()->keyBy('id');
        foreach ($rows as $r) {
            $m = $mats[$r->material_id] ?? null;
            $stored = (float) ($r->estimated_cost ?? 0);
            $sum += $stored > 0 ? $stored : (float) ($r->{$qty} ?? 0) * ($m ? $this->priceOf($m) : 0);
        }
        return round($sum, 2);
    }

    private function cockpit(): array
    {
        [$from, $to, $label] = $this->rangeWindow();

        $revenue = (float) Payment::where('status', 'verified')
            ->whereBetween('verified_at', [$from, $to])->sum('amount');

        $hasBpb = Schema::hasTable('purchase_receipts');
        $purchases = $hasBpb
            ? (float) DB::table('purchase_receipts')->whereBetween('receipt_date', [$from->toDateString(), $to->toDateString()])->sum('total_cost')
            : 0.0;
        $bpbCount = $hasBpb
            ? DB::table('purchase_receipts')->whereBetween('receipt_date', [$from->toDateString(), $to->toDateString()])->count()
            : 0;

        $margin = $revenue - $purchases;
        $marginPct = $revenue > 0 ? round($margin / $revenue * 100, 1) : 0.0;

        $newOrders = Order::whereBetween('created_at', [$from, $to])->count();
        $doneOrders = Order::where('status', 'completed')->whereBetween('updated_at', [$from, $to])->count();

        $receivable = 0.0; $overdueValue = 0.0; $overdueCount = 0; $openCount = 0;
        foreach (Invoice::whereColumn('total_paid', '<', 'total_amount')->get(['id', 'total_amount', 'total_paid', 'due_date']) as $i) {
            $out = max(0, round((float) $i->total_amount - (float) $i->total_paid, 2));
            if ($out <= 0) continue;
            $openCount++;
            $receivable += $out;
            if ($i->due_date && Carbon::parse($i->due_date)->endOfDay()->isPast()) {
                $overdueCount++;
                $overdueValue += $out;
            }
        }
        $healthyPct = $receivable > 0 ? max(0, min(100, (int) round(($receivable - $overdueValue) / $receivable * 100))) : 100;

        $prPending = Schema::hasTable('purchase_requests') ? PurchaseRequest::where('status', 'pending')->count() : 0;
        $prValue = $this->prEstimate();
        $waitingInvoice = Order::where('status', 'waiting_invoice')->count();

        $activeMats = Material::where('is_active', true)->get();
        $metrics = StockMetrics::forMaterials($activeMats);
        $criticalTotal = 0; $outOfStock = 0;
        foreach ($metrics as $mm) {
            if (in_array($mm['status'], ['mendesak', 'peringatan'], true)) $criticalTotal++;
            if ($mm['n'] <= 0) $outOfStock++;
        }
        $noRop = Material::where('is_active', true)->where(function ($q) {
            $q->whereNull('minimum_stock')->orWhere('minimum_stock', '<=', 0);
        })->count();

        $svcTotal = Service::where('is_active', true)->count();
        $withBom = Schema::hasTable('service_boms')
            ? (int) DB::table('service_boms')->where('is_active', true)->distinct()->count('service_id')
            : 0;
        $noBom = max(0, $svcTotal - $withBom);

        $pick = function (array $names) {
            foreach ($names as $n) if (Route::has($n)) return $n;
            return null;
        };
        $rPr = $pick(['admin.purchase-requests']);
        $rOrders = $pick(['admin.orders']);
        $rMat = $pick(['admin.materials']);
        $rSvc = $pick(['admin.services']);
        $rProdReq = $pick(['admin.production.requests']);
        $rBom = $pick(['admin.boms', 'admin.service-boms', 'admin.bom']);
        $rProd = $pick(['admin.production']);
        $rInv = $pick(['admin.inventory']);

        $money = fn($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');

        $decisions = [];
        if ($prPending > 0 && $rPr) {
            $decisions[] = ['score' => 1000 + $prPending * 10 + (int) min(400, $prValue / 100000), 'sev' => 'critical', 'icon' => 'cart',
                'title' => 'Setujui purchase request', 'why' => 'Produksi menunggu keputusan Anda. Bahan belum bisa dipesan.',
                'meta' => $prPending . ' pengajuan' . ($prValue > 0 ? ' - estimasi ' . $money($prValue) : ''),
                'count' => $prPending, 'cta' => 'Tinjau & setujui', 'url' => route($rPr)];
        }
        if ($overdueCount > 0 && $rOrders) {
            $decisions[] = ['score' => 900 + $overdueCount * 8 + (int) min(400, $overdueValue / 1000000), 'sev' => 'critical', 'icon' => 'clock',
                'title' => 'Tagih piutang lewat jatuh tempo', 'why' => 'Uang tertahan di pelanggan. Perlu follow-up hari ini.',
                'meta' => $overdueCount . ' invoice - ' . $money($overdueValue),
                'count' => $overdueCount, 'cta' => 'Lihat penagihan', 'url' => route($rOrders, ['status' => 'unpaid'])];
        }
        if ($criticalTotal > 0 && ($rProdReq || $rMat)) {
            $decisions[] = ['score' => 800 + $criticalTotal * 12 + $outOfStock * 40, 'sev' => 'critical', 'icon' => 'box',
                'title' => 'Bahan kritis / habis', 'why' => 'Stok bersih di bawah batas minimum. Order bisa tertahan.',
                'meta' => $criticalTotal . ' bahan' . ($outOfStock > 0 ? ' - ' . $outOfStock . ' habis total' : ''),
                'count' => $criticalTotal, 'cta' => 'Ajukan pembelian', 'url' => route($rProdReq ?: $rMat)];
        }
        if ($waitingInvoice > 0 && $rOrders) {
            $decisions[] = ['score' => 600 + $waitingInvoice * 6, 'sev' => 'warning', 'icon' => 'file',
                'title' => 'Pesanan belum ditagih', 'why' => 'Pelanggan belum bisa membayar sampai invoice terbit.',
                'meta' => $waitingInvoice . ' pesanan menunggu invoice',
                'count' => $waitingInvoice, 'cta' => 'Terbitkan invoice', 'url' => route($rOrders, ['status' => 'waiting_invoice'])];
        }
        if ($noBom > 0 && ($rBom || $rSvc)) {
            $decisions[] = ['score' => 400 + $noBom * 3, 'sev' => 'warning', 'icon' => 'flask',
                'title' => 'Layanan tanpa resep bahan', 'why' => 'MRP tidak bisa menghitung kebutuhan bahan layanan ini.',
                'meta' => $noBom . ' dari ' . $svcTotal . ' layanan aktif',
                'count' => $noBom, 'cta' => 'Lengkapi BOM', 'url' => route($rBom ?: $rSvc)];
        }
        if ($noRop > 0 && $rMat) {
            $decisions[] = ['score' => 300 + $noRop * 2, 'sev' => 'info', 'icon' => 'target',
                'title' => 'Batas minimum belum diset', 'why' => 'Tanpa ROP, sistem tidak bisa memperingatkan restock.',
                'meta' => $noRop . ' bahan tanpa batas minimum',
                'count' => $noRop, 'cta' => 'Set batas minimum', 'url' => route($rMat)];
        }
        usort($decisions, fn($a, $b) => $b['score'] <=> $a['score']);

        $pipeMeta = [
            'waiting_invoice' => ['Menunggu Invoice', '#94a3b8'],
            'unpaid'          => ['Belum Dibayar', '#ef4444'],
            'paid'            => ['Siap Produksi', '#c8ec3f'],
            'processing'      => ['Sedang Dicetak', '#fbbf24'],
            'qc'              => ['Quality Control', '#a78bfa'],
            'shipping'        => ['Siap Diserahkan', '#38bdf8'],
        ];
        $pipeCounts = $this->orderPipeline();
        $pipeTotal = array_sum($pipeCounts);
        $pipeline = [];
        foreach ($pipeMeta as $k => $m) {
            $pipeline[] = ['key' => $k, 'label' => $m[0], 'hue' => $m[1], 'count' => $pipeCounts[$k] ?? 0,
                'url' => $rProd ? route($rProd, ['stage' => $k]) : ($rOrders ? route($rOrders, ['status' => $k]) : null)];
        }

        $idShort = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $trendRows = [];
        for ($i = 5; $i >= 0; $i--) {
            $mo = now()->copy()->subMonths($i);
            $a = $mo->copy()->startOfMonth();
            $b = $mo->copy()->endOfMonth();
            $rev = (float) Payment::where('status', 'verified')->whereBetween('verified_at', [$a, $b])->sum('amount');
            $pur = $hasBpb ? (float) DB::table('purchase_receipts')->whereBetween('receipt_date', [$a->toDateString(), $b->toDateString()])->sum('total_cost') : 0.0;
            $trendRows[] = ['label' => $idShort[(int) $mo->format('n')] . ' ' . $mo->format('y'), 'revenue' => $rev, 'purchase' => $pur];
        }
        $trendKey = $this->trend === 'purchase' ? 'purchase' : 'revenue';
        $trendMax = 0.0;
        foreach ($trendRows as $t) $trendMax = max($trendMax, $t[$trendKey]);
        foreach ($trendRows as $i => $t) {
            $trendRows[$i]['value'] = $t[$trendKey];
            $trendRows[$i]['bar'] = $trendMax > 0 ? max(3, (int) round($t[$trendKey] / $trendMax * 100)) : 3;
        }

        $urgent = count(array_filter($decisions, fn($d) => $d['sev'] === 'critical'));
        $summary = $urgent > 0
            ? $urgent . ' hal mendesak perlu keputusan Anda'
            : (count($decisions) > 0 ? count($decisions) . ' hal perlu ditinjau' : 'Tidak ada yang menunggu keputusan Anda');

        return [
            'rangeLabel' => $label,
            'checkedAt' => $this->checkedAt !== '' ? $this->checkedAt : now()->format('H:i:s'),
            'summary' => $summary,
            'decisions' => $decisions,
            'decisionTotal' => count($decisions),
            'metrics' => [
                'revenue' => round($revenue, 2),
                'purchases' => round($purchases, 2),
                'margin' => round($margin, 2),
                'margin_pct' => $marginPct,
                'bpb_count' => $bpbCount,
                'new_orders' => $newOrders,
                'done_orders' => $doneOrders,
                'receivable' => round($receivable, 2),
                'open_count' => $openCount,
                'overdue_count' => $overdueCount,
                'overdue_value' => round($overdueValue, 2),
                'healthy_pct' => $healthyPct,
                'pr_pending' => $prPending,
                'critical' => $criticalTotal,
            ],
            'pipeline' => $pipeline,
            'pipeTotal' => $pipeTotal,
            'trendRows' => $trendRows,
            'trendMax' => $trendMax,
            'prodUrl' => $rProd ? route($rProd) : null,
            'invUrl' => $rInv ? route($rInv) : null,
            'brand' => (string) config('app.brand.name', config('app.name', 'FC Murni Jaya')),
        ];
    }

    private function csData(): array
    {
        $me = auth()->user();
        $DB = \Illuminate\Support\Facades\DB::class;
        $cols = \Illuminate\Support\Facades\Schema::getColumnListing('orders');
        $hasCreatedBy = in_array('created_by', $cols, true);
        $hasInvoiceRel = method_exists(\App\Models\Order::class, 'invoice');
        $statusVals = $DB::table('orders')->select('status')->distinct()->pluck('status')->all();
        $invTable = \Illuminate\Support\Facades\Schema::hasTable('invoices');
        $invCols = $invTable ? \Illuminate\Support\Facades\Schema::getColumnListing('invoices') : [];
        $hasTotal = in_array('total_amount', $invCols, true);
        $hasPaid  = in_array('total_paid', $invCols, true);
        $hasDue   = in_array('due_date', $invCols, true);

        /* --- koleksi tampilan (max 10) --- */
        $waitingQuery = \App\Models\Order::query();
        if (in_array('waiting_invoice', $statusVals, true)) {
            $waitingQuery->where('status', 'waiting_invoice');
        } elseif ($hasInvoiceRel) {
            $waitingQuery->where('status', 'unpaid')->whereDoesntHave('invoice');
        } else {
            $waitingQuery->whereRaw('1 = 0');
        }
        $waitingInvoice = (clone $waitingQuery)->latest('created_at')->take(10)->get();
        $unpaidOrders   = \App\Models\Order::where('status', 'unpaid')->latest('created_at')->take(10)->get();
        $readyOrders    = \App\Models\Order::where('status', 'shipping')->latest('created_at')->take(10)->get();
        $production = [
            'paid'       => (int) \Illuminate\Support\Facades\DB::table('orders')->where('status', 'paid')->count(),
            'processing' => (int) \Illuminate\Support\Facades\DB::table('orders')->where('status', 'processing')->count(),
            'qc'         => (int) \Illuminate\Support\Facades\DB::table('orders')->where('status', 'qc')->count(),
        ];

        /* --- hitungan dasar --- */
        $cntWaiting = (clone $waitingQuery)->count();
        $cntUnpaid  = $DB::table('orders')->where('status', 'unpaid')->count();
        $cntReady   = $DB::table('orders')->where('status', 'shipping')->count();

        /* --- piutang & jatuh tempo (dari invoices bila ada) --- */
        $receivable = 0; $overdueCount = 0; $overdueValue = 0; $waitingValue = 0;
        if ($invTable && $hasTotal) {
            $base = $DB::table('invoices');
            $receivable = (float) ($hasPaid
                ? $base->selectRaw('COALESCE(SUM(total_amount - total_paid), 0) AS s')->value('s')
                : $base->where('status', '!=', 'paid')->sum('total_amount'));
            if ($hasDue) {
                $od = $DB::table('invoices')->where('due_date', '<', now())->where('status', '!=', 'paid');
                $overdueCount = (clone $od)->count();
                $overdueValue = (float) ($hasPaid
                    ? (clone $od)->selectRaw('COALESCE(SUM(total_amount - total_paid), 0) AS s')->value('s')
                    : (clone $od)->sum('total_amount'));
            }
            if ($hasInvoiceRel) {
                $wv = $DB::table('orders')->where('status', 'unpaid')->whereDoesntHave('invoice');
                $waitingValue = (float) ($hasPaid ? 0 : 0);
            }
        }

        /* --- hari ini --- */
        $todayOrders   = $DB::table('orders')->whereDate('created_at', today())->count();
        $todayInvoices = $invTable ? $DB::table('invoices')->whereDate('created_at', today())->count() : 0;

        $stats = [
            'waiting'        => $cntWaiting,
            'unpaid'         => $cntUnpaid,
            'ready'          => $cntReady,
            'receivable'     => $receivable,
            'overdue_count'  => $overdueCount,
            'overdue_value'  => $overdueValue,
            'waiting_value'  => $waitingValue,
            'shown_waiting'  => min(10, $cntWaiting),
            'shown_unpaid'   => min(10, $cntUnpaid),
            'shown_ready'    => min(10, $cntReady),
            'today_orders'   => $todayOrders,
            'today_invoices' => $todayInvoices,
            'production'     => $DB::table('orders')->whereIn('status', ['processing', 'qc'])->count(),
            'inProduction'   => $DB::table('orders')->whereIn('status', ['paid', 'processing', 'qc'])->count(),
            'myCreatedOrders'=> $hasCreatedBy
                ? $DB::table('orders')->where('created_by', $me->id)->count()
                : $DB::table('orders')->whereBetween('created_at', [now()->startOfMonth(), now()])->count(),
        ];

        $csToday = $todayOrders;
        $agingBars = [
            '0-7'  => $DB::table('orders')->where('status', 'unpaid')->whereBetween('created_at', [now()->subDays(7), now()])->count(),
            '8-30' => $DB::table('orders')->where('status', 'unpaid')->whereBetween('created_at', [now()->subDays(30), now()->subDays(8)])->count(),
            '31+'  => $DB::table('orders')->where('status', 'unpaid')->where('created_at', '<', now()->subDays(30))->count(),
        ];

        return [
            'waitingInvoice' => $waitingInvoice,
            'unpaidOrders'   => $unpaidOrders,
            'readyOrders'    => $readyOrders,
            'production'     => $production,
            'stats'          => $stats,
            'csToday'        => $csToday,
            'agingBars'      => $agingBars,
            'refresh'        => false,
            'csHasFilter'    => false,
            'inProduction'   => $stats['inProduction'] ?? 0,
            'myCreatedOrders'=> $stats['myCreatedOrders'] ?? 0,
        ];
    }

    private function orderPipeline(): array
    {
        return [
            'waiting_invoice' => Order::where('status', 'waiting_invoice')->count(),
            'unpaid'          => Order::where('status', 'unpaid')->count(),
            'paid'            => Order::where('status', 'paid')->count(),
            'processing'      => Order::where('status', 'processing')->count(),
            'qc'              => Order::where('status', 'qc')->count(),
            'shipping'        => Order::where('status', 'shipping')->count(),
        ];
    }

    private function revenueChartData(): array
    {
        $labels = []; $values = []; $counts = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $stats = Payment::where('status', 'verified')
                ->whereBetween('verified_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->selectRaw('SUM(amount) as total, COUNT(*) as count')->first();
            $labels[] = $month->format('M Y');
            $values[] = (float) ($stats->total ?? 0);
            $counts[] = (int) ($stats->count ?? 0);
        }
        return ['labels' => $labels, 'values' => $values, 'counts' => $counts];
    }

    private function criticalStockAlerts(): array
    {
        $mats = Material::with('category')->where('is_active', true)->get();
        $metrics = StockMetrics::forMaterials($mats);

        $rows = [];
        foreach ($mats as $m) {
            $mm = $metrics[(int) $m->id] ?? null;
            if (!$mm) continue;
            if (!in_array($mm['status'], ['mendesak', 'peringatan'], true)) continue;

            $rows[] = [
                'id' => $m->id, 'name' => $m->name, 'unit' => $m->unit ?? 'm²',
                'stock' => $mm['s'], 'blocked' => $mm['b'], 'usable' => $mm['u'],
                'reserved' => $mm['r'], 'available' => $mm['u'],
                'pipeline' => $mm['shortage'],
                'net_available' => $mm['n'],
                'minimum_stock' => $mm['min'], 'rop' => $mm['rop'],
                'status' => $mm['n'] <= 0 ? 'out_of_stock' : 'critical',
                'status_label' => $mm['status'],
            ];
        }

        usort($rows, fn($a, $b) => $a['net_available'] <=> $b['net_available']);
        return array_slice($rows, 0, 8);
    }}
