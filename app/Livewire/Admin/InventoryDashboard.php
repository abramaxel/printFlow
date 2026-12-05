<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Material;
use App\Models\Category;
use App\Models\PurchaseRequest;
use App\Models\PurchaseReceipt;
use App\Models\SystemParameter;
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

#[Layout('components.layouts.admin')]
#[Title('Dashboard Inventory')]
class InventoryDashboard extends Component
{
    public int $range = 30;
    public string $search = '';
    public string $categoryFilter = 'all';
    public string $statusFilter = 'all';
    public string $sort = 'urgency';
    public bool $showAll = false;
    public bool $canSeeMoney = false;

    private array $tables = [];

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'admin', 'produksi', 'production', 'gudang'], true)) {
            abort(403, 'Dashboard Inventory hanya untuk staf internal.');
        }

        // Peran gudang/produksi melihat stok TANPA nilai rupiah
        $this->canSeeMoney = in_array($role, ['owner', 'super_admin', 'admin'], true);

        $r = (int) request('range', 30);
        if (in_array($r, [30, 60, 90], true)) $this->range = $r;
    }

    private function hasTable(string $t): bool
    {
        if (empty($this->tables)) {
            try {
                $list = Schema::getTableListing();
                $this->tables = array_map(fn($x) => str_contains($x, '.') ? substr($x, strrpos($x, '.') + 1) : $x, $list);
            } catch (\Throwable $e) {
                $this->tables = [];
            }
        }
        if (!empty($this->tables)) return in_array($t, $this->tables, true);
        return Schema::hasTable($t);
    }

    public function setRange(int $days): void
    {
        if (in_array($days, [30, 60, 90], true)) $this->range = $days;
    }

    public function setStatusFilter(string $v): void { $this->statusFilter = $v; $this->showAll = false; }
    public function toggleAll(): void { $this->showAll = !$this->showAll; }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = 'all';
        $this->statusFilter = 'all';
        $this->sort = 'urgency';
        $this->showAll = false;
    }

    /** Tanda mutasi terhadap stok FISIK. reserve/release = 0. */
    private function movementSign(string $type, string $sub): int
    {
        return match (strtolower($type)) {
            'in' => 1,
            'out' => -1,
            'adjustment' => in_array($sub, ['decrease', 'write_off'], true) ? -1 : 1,
            default => 0,
        };
    }

    /** Pesan tindakan dari bucket — BACA-SAJA, tidak menerbitkan PR. */
    private function actionFromBuckets(array $buckets, bool $hasPending, $approvedPrs, int $lead): ?string
    {
        $today = now()->toDateString();

        foreach ($approvedPrs as $pr) {
            $eta = $pr->estimated_arrival_date?->toDateString()
                ?? ($pr->approved_at ? $pr->approved_at->copy()->addDays($lead)->toDateString() : null);
            if ($eta && $eta < $today) return 'LEWAT JATUH TEMPO';
        }

        foreach ($buckets as $b) {
            if (!D::isPos($b['planned'])) continue;
            if ($b['release_by'] === null) continue;
            if ($b['release_by'] < $today) return 'PERCEPAT';
            if ($b['release_by'] === $today) return $hasPending ? 'TUNDA' : 'PESAN SEKARANG';
            return $hasPending ? 'TUNDA' : null;
        }

        return null;
    }

    public function render()
    {
        $since = now()->subDays($this->range - 1)->startOfDay();
        $sinceDate = $since->toDateString();
        $today = now()->toDateString();

        $usageDays = max(1, SystemParameter::int('usage_observation_days', 30));
        $usageSince = now()->subDays($usageDays)->startOfDay();
        $warnDays = SystemParameter::int('expiry_warning_days', 30);

        $categories = Category::orderBy('name')->get(['id', 'name'])->keyBy('id');
        $materials = Material::orderBy('name')->get();

        // ===== AGREGAT MASSAL (bukan per bahan) =====
        $blocked = []; $batchValue = [];
        if ($this->hasTable('material_batches')) {
            foreach (DB::table('material_batches')
                ->selectRaw("material_id,
                    COALESCE(SUM(CASE WHEN status='expired' OR (expiry_date IS NOT NULL AND expiry_date < ?) THEN remaining_quantity ELSE 0 END),0) as b,
                    COALESCE(SUM(remaining_quantity * unit_cost),0) as v", [$today])
                ->groupBy('material_id')->get() as $r) {
                $blocked[(int) $r->material_id] = (float) $r->b;
                $batchValue[(int) $r->material_id] = (float) $r->v;
            }
        }

        $usage = [];
        if ($this->hasTable('material_movements')) {
            foreach (DB::table('material_movements')
                ->where('movement_type', 'out')
                ->whereIn('sub_type', Material::USAGE_SUBTYPES)
                ->where('movement_date', '>=', $usageSince)
                ->selectRaw('material_id, COALESCE(SUM(quantity),0) as q')
                ->groupBy('material_id')->get() as $r) {
                $usage[(int) $r->material_id] = (float) $r->q;
            }
        }

        $shortage = [];
        if ($this->hasTable('batch_material_requirements')) {
            foreach (DB::table('batch_material_requirements')
                ->selectRaw('material_id, COALESCE(SUM(shortage_quantity),0) as s')
                ->groupBy('material_id')->get() as $r) {
                $shortage[(int) $r->material_id] = (float) $r->s;
            }
        }

        $scheduled = [];
        foreach (DB::table('purchase_requests')
            ->whereIn('status', ['approved', 'partially_received'])
            ->selectRaw('material_id, COALESCE(SUM(GREATEST(0, COALESCE(approved_quantity, requested_quantity) - COALESCE(received_quantity,0))),0) as s')
            ->groupBy('material_id')->get() as $r) {
            $scheduled[(int) $r->material_id] = (float) $r->s;
        }

        // ===== Deret harian dengan klasifikasi benar =====
        $daily = [];
        for ($i = 0; $i < $this->range; $i++) {
            $d = $since->copy()->addDays($i)->toDateString();
            $daily[$d] = ['in' => 0.0, 'out' => 0.0, 'in_val' => 0.0, 'out_val' => 0.0];
        }
        $outByMaterial = [];
        $inQty = 0.0; $outQty = 0.0; $inVal = 0.0; $outVal = 0.0;
        $lastOut = [];

        if ($this->hasTable('material_movements')) {
            foreach (DB::table('material_movements')
                ->where('movement_date', '>=', $sinceDate)
                ->get(['material_id', 'movement_type', 'sub_type', 'quantity', 'total_cost', 'movement_date']) as $r) {

                $sign = $this->movementSign((string) $r->movement_type, (string) ($r->sub_type ?? ''));
                if ($sign === 0) continue;   // reserve/release tidak mengubah fisik

                $day = substr((string) $r->movement_date, 0, 10);
                $q = (float) $r->quantity;
                $v = (float) $r->total_cost;
                $key = $sign < 0 ? 'out' : 'in';

                if (isset($daily[$day])) {
                    $daily[$day][$key] += $q;
                    $daily[$day][$key . '_val'] += $v;
                }

                if ($sign < 0) {
                    $outQty += $q; $outVal += $v;
                    $mid = (int) $r->material_id;
                    $outByMaterial[$mid] ??= ['qty' => 0.0, 'val' => 0.0];
                    $outByMaterial[$mid]['qty'] += $q;
                    $outByMaterial[$mid]['val'] += $v;
                } else {
                    $inQty += $q; $inVal += $v;
                }
            }

            $lastOut = DB::table('material_movements')
                ->where('movement_type', 'out')
                ->whereIn('sub_type', Material::USAGE_SUBTYPES)
                ->selectRaw('material_id, MAX(movement_date) as last_out')
                ->groupBy('material_id')
                ->pluck('last_out', 'material_id')->all();
        }

        // ===== PR =====
        $pendingPrs = PurchaseRequest::with('material')->where('status', 'pending')
            ->orderByRaw("CASE WHEN urgency='critical' THEN 0 WHEN urgency='warning' THEN 1 ELSE 2 END")
            ->latest()->get();
        $approvedPrs = PurchaseRequest::with('material')->whereIn('status', ['approved', 'partially_received'])->get();
        $approvedByMaterial = $approvedPrs->groupBy('material_id');
        $pendingByMaterial = $pendingPrs->keyBy('material_id');

        // ===== Batch mendekati kedaluwarsa (BELUM lewat tanggal) =====
        $expiring = [];
        $expireValue = 0.0;
        if ($this->hasTable('material_batches')) {
            foreach (DB::table('material_batches')
                ->where('status', 'active')
                ->where('remaining_quantity', '>', 0)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', now()->addDays($warnDays)->toDateString())
                ->orderBy('expiry_date')->limit(12)->get() as $b) {
                $val = round((float) $b->remaining_quantity * (float) $b->unit_cost, 2);
                $expireValue += $val;
                $expiring[] = [
                    'batch' => (string) $b->batch_number,
                    'material_id' => (int) $b->material_id,
                    'qty' => (float) $b->remaining_quantity,
                    'value' => $val,
                    'expiry' => Carbon::parse($b->expiry_date)->format('d M Y'),
                    'days' => (int) now()->startOfDay()->diffInDays(Carbon::parse($b->expiry_date)->startOfDay(), false),
                    'supplier' => (string) ($b->supplier ?? ''),
                ];
            }
        }

        $monthCount = 0; $monthValue = 0.0; $topSuppliers = [];
        if ($this->hasTable('purchase_receipts')) {
            $agg = PurchaseReceipt::whereYear('receipt_date', now()->year)->whereMonth('receipt_date', now()->month)
                ->selectRaw('COUNT(*) as c, COALESCE(SUM(total_cost),0) as v')->first();
            $monthCount = (int) ($agg->c ?? 0);
            $monthValue = (float) ($agg->v ?? 0);

            if ($this->hasTable('suppliers')) {
                $topSuppliers = DB::table('purchase_receipts')
                    ->join('suppliers', 'suppliers.id', '=', 'purchase_receipts.supplier_id')
                    ->whereYear('purchase_receipts.receipt_date', now()->year)
                    ->whereMonth('purchase_receipts.receipt_date', now()->month)
                    ->selectRaw('suppliers.name, COUNT(*) as c, SUM(purchase_receipts.total_cost) as v')
                    ->groupBy('suppliers.name')->orderByDesc('v')->limit(4)->get()
                    ->map(fn($s) => ['name' => (string) $s->name, 'count' => (int) $s->c, 'value' => (float) $s->v])->all();
            }
        }

        // ===== Baris bahan =====
        $rows = [];
        $byCategory = [];
        $totalValue = 0.0; $netValue = 0.0; $reservedValue = 0.0;
        $critical = 0; $empty = 0; $low = 0; $over = 0; $noRop = 0; $noPrice = 0; $sku = 0;
        $restockCost = 0.0;

        foreach ($materials as $m) {
            $id = (int) $m->id;
            $active = (bool) ($m->is_active ?? true);

            $s = D::of($m->stock);
            $b = $m->is_batch_tracked ? D::of($blocked[$id] ?? 0) : D::of(0);
            $u = D::max(0, D::sub($s, $b));
            $r = D::of($m->stock_reserved);
            $n = D::sub($u, $r);

            $avg = D::div($usage[$id] ?? 0, $usageDays);
            $lead = (int) ($m->lead_time_days ?? 0);
            $ss = D::of($m->safety_stock);
            $min = D::of($m->minimum_stock);
            $max = D::of($m->maximum_stock);
            $rop = D::max(D::add(D::mul($avg, $lead), $ss), $min);

            $modelStatus = D::cmp($n, $ss) <= 0 ? 'mendesak'
                : (D::cmp($n, $rop) <= 0 ? 'peringatan'
                : (D::isPos($max) && D::cmp($n, $max) > 0 ? 'berlebih' : 'aman'));

            $status = match ($modelStatus) {
                'mendesak' => D::cmp($n, 0) <= 0 ? 'habis' : 'kritis',
                'peringatan' => 'rendah',
                'berlebih' => 'over',
                default => 'aman',
            };

            $short = D::of($shortage[$id] ?? 0);
            $sched = D::of($scheduled[$id] ?? 0);
            $netShortage = D::max(0, D::sub(D::sub($short, $n), $sched));
            $base = D::isPos($netShortage) ? $netShortage : D::max(0, D::sub($rop, $n));
            $suggest = D::isPos($base) ? $m->applyLotSizing($base) : D::of(0);
            if (strtolower((string) $m->unit) === 'pcs') $suggest = D::ceilToInt($suggest);

            $buy = (float) ($m->purchase_price ?? 0);
            $value = $m->is_batch_tracked ? ($batchValue[$id] ?? 0.0) : round((float) $m->stock * $buy, 2);
            $suggestCost = round((float) $suggest * $buy, 2);

            $catName = (string) ($categories[$m->category_id]->name ?? 'Tanpa divisi');
            $nFloat = (float) $n; $ropFloat = (float) $rop;

            if ($active) {
                $sku++;
                $totalValue += $value;
                $netValue += round(max(0, $nFloat) * $buy, 2);
                $reservedValue += round((float) $r * $buy, 2);
                if ($buy <= 0 && (float) $m->stock > 0) $noPrice++;
                if (D::cmp($min, 0) <= 0) $noRop++;
                $byCategory[$catName] = ($byCategory[$catName] ?? 0.0) + $value;

                if ($status === 'habis') $empty++;
                if ($status === 'rendah') $low++;
                if ($status === 'over') $over++;
                if (in_array($status, ['habis', 'kritis'], true)) { $critical++; $restockCost += $suggestCost; }
            }

            $lo = $lastOut[$id] ?? null;
            $idleDays = $lo ? (int) Carbon::parse($lo)->startOfDay()->diffInDays(now()->startOfDay()) : null;

            $rows[] = [
                'id' => $id,
                'name' => (string) $m->name,
                'category' => $catName,
                'category_id' => $m->category_id,
                'unit' => (string) ($m->unit ?? 'm²'),
                'active' => $active,
                'stock' => (float) $m->stock,
                'blocked' => (float) $b,
                'usable' => (float) $u,
                'reserved' => (float) $r,
                'net' => $nFloat,
                'min' => (float) $min,
                'max' => (float) $max,
                'rop' => $ropFloat,
                'price' => $buy,
                'value' => round($value, 2),
                'status' => $status,
                'status_label' => $modelStatus,
                'urgency' => (D::isPos($short) || D::isZero($n)) ? 'critical'
                    : (in_array($modelStatus, ['mendesak', 'peringatan'], true) ? 'warning' : 'normal'),
                'coverage' => $ropFloat > 0 ? max(0, min(100, (int) round(max(0, $nFloat) / $ropFloat * 100))) : ($nFloat > 0 ? 100 : 0),
                'lead' => max(0, $lead),
                'suggest' => (float) $suggest,
                'suggest_cost' => $suggestCost,
                'no_rop' => D::cmp($min, 0) <= 0,
                'no_price' => $buy <= 0,
                'demand' => (float) $short,
                'used_qty' => round($outByMaterial[$id]['qty'] ?? 0, 4),
                'used_val' => round($outByMaterial[$id]['val'] ?? 0, 2),
                'idle_days' => $idleDays,
                'batch' => (bool) ($m->is_batch_tracked ?? false),
            ];
        }

        // ===== PR pending & kedatangan =====
        $pendingValue = 0.0;
        $pendingList = [];
        foreach ($pendingPrs as $pr) {
            $m = $pr->material;
            $price = $m ? (float) ($m->purchase_price ?? 0) : 0.0;
            $est = (float) $pr->estimated_cost > 0 ? (float) $pr->estimated_cost : round((float) $pr->requested_quantity * $price, 2);
            $pendingValue += $est;
            $pendingList[] = [
                'id' => $pr->id,
                'number' => (string) $pr->pr_number,
                'material' => $m->name ?? 'Bahan dihapus',
                'qty' => (float) $pr->requested_quantity,
                'unit' => (string) ($pr->unit ?: ($m->unit ?? 'm²')),
                'urgency' => (string) $pr->urgency,
                'estimate' => $est,
                'needed' => $pr->needed_by_date?->format('d M Y'),
                'age' => $pr->created_at ? (int) $pr->created_at->diffInDays(now()) : 0,
            ];
        }

        $incomingValue = 0.0;
        foreach ($approvedPrs as $pr) {
            $m = $pr->material;
            $price = $m ? (float) ($m->purchase_price ?? 0) : 0.0;
            $remain = max(0, (float) ($pr->approved_quantity ?? $pr->requested_quantity) - (float) $pr->received_quantity);
            $incomingValue += round($remain * $price, 2);
        }

        // ===== T-1 & T-2: maksimal 5 bahan paling mendesak, BACA-SAJA =====
        $attention = array_values(array_filter($rows, fn($r) => $r['active'] && in_array($r['status'], ['habis', 'kritis', 'rendah'], true)));
        usort($attention, fn($a, $b) => [$a['net'] <= 0 ? 0 : 1, $a['coverage']] <=> [$b['net'] <= 0 ? 0 : 1, $b['coverage']]);
        $attention = array_slice($attention, 0, 5);

        $tp = app(\App\Services\TimePhasedMrp::class);
        $timephased = [];
        foreach ($attention as $r) {
            $m = $materials->firstWhere('id', $r['id']);
            if (!$m) continue;
            $plan = $tp->build($m);
            $timephased[] = [
                'material_id' => $r['id'],
                'name' => $r['name'],
                'unit' => $r['unit'],
                'opening' => $plan['opening_usable'],
                'horizon' => $plan['horizon_days'],
                'buckets' => array_slice($plan['buckets'], 0, 7),
                'action' => $this->actionFromBuckets(
                    $plan['buckets'],
                    isset($pendingByMaterial[$r['id']]),
                    $approvedByMaterial[$r['id']] ?? collect(),
                    (int) $m->lead_time_days
                ),
            ];
        }

        // ===== Restock, movers, idle, komposisi, deret =====
        $restock = [];
        foreach ($rows as $r) {
            if (!$r['active'] || !in_array($r['status'], ['habis', 'kritis'], true)) continue;
            $r['pr_number'] = $pendingByMaterial[$r['id']]->pr_number ?? null;
            $restock[] = $r;
        }
        usort($restock, fn($a, $b) => [$a['net'] <= 0 ? 0 : 1, $a['coverage']] <=> [$b['net'] <= 0 ? 0 : 1, $b['coverage']]);

        $movers = [];
        $moverSource = empty($outByMaterial) ? 'demand' : 'movement';
        foreach ($rows as $r) {
            $qty = $moverSource === 'movement' ? $r['used_qty'] : $r['demand'];
            if ($qty <= 0) continue;
            $movers[] = ['name' => $r['name'], 'unit' => $r['unit'], 'qty' => $qty, 'value' => $moverSource === 'movement' ? $r['used_val'] : round($qty * $r['price'], 2), 'net' => $r['net'], 'status' => $r['status']];
        }
        usort($movers, fn($a, $b) => $b['qty'] <=> $a['qty']);
        $movers = array_slice($movers, 0, 6);
        $moverMax = $movers ? max(array_column($movers, 'qty')) : 0;
        foreach ($movers as $i => $mv) $movers[$i]['share'] = $moverMax > 0 ? (int) round($mv['qty'] / $moverMax * 100) : 0;

        $idle = [];
        $idleValue = 0.0;
        foreach ($rows as $r) {
            if (!$r['active'] || $r['stock'] <= 0) continue;
            $isIdle = $r['idle_days'] === null ? true : $r['idle_days'] >= $this->range;
            if (!$isIdle || $r['demand'] > 0) continue;
            $idleValue += $r['value'];
            $idle[] = $r;
        }
        usort($idle, fn($a, $b) => $b['value'] <=> $a['value']);
        $idleTotal = count($idle);
        $idle = array_slice($idle, 0, 6);

        arsort($byCategory);
        $hues = ['#c8ec3f', '#38bdf8', '#fbbf24', '#f472b6', '#34d399', '#a78bfa', '#fb7185', '#22d3ee'];
        $composition = [];
        $ci = 0;
        $catMax = $byCategory ? max($byCategory) : 0;
        foreach ($byCategory as $name => $val) {
            $composition[] = [
                'name' => $name,
                'value' => round($val, 2),
                'share' => $totalValue > 0 ? round($val / $totalValue * 100, 1) : 0,
                'bar' => $catMax > 0 ? max(3, (int) round($val / $catMax * 100)) : 3,
                'hue' => $hues[$ci % count($hues)],
            ];
            if (++$ci >= 8) break;
        }

        $peak = 0.0;
        foreach ($daily as $d) $peak = max($peak, $d['in'], $d['out']);
        $series = [];
        foreach ($daily as $day => $d) {
            $series[] = [
                'day' => Carbon::parse($day)->format('d M'),
                'in' => round($d['in'], 2),
                'out' => round($d['out'], 2),
                'in_pct' => $peak > 0 ? max($d['in'] > 0 ? 3 : 0, (int) round($d['in'] / $peak * 100)) : 0,
                'out_pct' => $peak > 0 ? max($d['out'] > 0 ? 3 : 0, (int) round($d['out'] / $peak * 100)) : 0,
            ];
        }

        $term = mb_strtolower(trim($this->search));
        $catalog = array_values(array_filter($rows, function ($r) use ($term) {
            if ($this->statusFilter === 'critical' && !in_array($r['status'], ['habis', 'kritis'], true)) return false;
            if ($this->statusFilter === 'idle' && !($r['stock'] > 0 && $r['demand'] <= 0 && ($r['idle_days'] === null || $r['idle_days'] >= $this->range))) return false;
            if ($this->statusFilter === 'norop' && !$r['no_rop']) return false;
            if ($this->statusFilter === 'over' && $r['status'] !== 'over') return false;
            if ($this->categoryFilter !== 'all' && (string) $r['category_id'] !== (string) $this->categoryFilter) return false;
            if ($term === '') return true;
            return str_contains(mb_strtolower($r['name']), $term) || str_contains(mb_strtolower($r['category']), $term);
        }));

        usort($catalog, function ($a, $b) {
            if ($this->sort === 'value') return $b['value'] <=> $a['value'];
            if ($this->sort === 'name') return strcmp($a['name'], $b['name']);
            if ($this->sort === 'stock') return $a['net'] <=> $b['net'];
            $rank = ['habis' => 0, 'kritis' => 1, 'rendah' => 2, 'over' => 3, 'aman' => 4];
            return [$rank[$a['status']] ?? 9, $a['coverage'], $a['name']] <=> [$rank[$b['status']] ?? 9, $b['coverage'], $b['name']];
        });

        $catalogTotal = count($catalog);
        if (!$this->showAll) $catalog = array_slice($catalog, 0, 12);

        $insights = [];
        if ($critical > 0) {
            $insights[] = ['tone' => 'danger', 'title' => $critical . ' bahan perlu restock sekarang', 'body' => ($empty > 0 ? $empty . ' di antaranya habis total. ' : '') . ($this->canSeeMoney ? 'Estimasi biaya pemulihan Rp ' . number_format($restockCost, 0, ',', '.') . '.' : 'Lihat saran kuantitas pada panel restock.'), 'action' => 'restock'];
        }
        if ($idleTotal > 0) {
            $insights[] = ['tone' => 'warning', 'title' => $idleTotal . ' bahan mengendap', 'body' => 'Tidak terpakai ' . $this->range . ' hari dan tidak ada kebutuhan produksi aktif.', 'action' => 'idle'];
        }
        if (count($expiring) > 0) {
            $insights[] = ['tone' => 'warning', 'title' => count($expiring) . ' batch mendekati kedaluwarsa', 'body' => 'Dalam ' . $warnDays . ' hari ke depan. Prioritaskan pemakaian FIFO.', 'action' => 'batch'];
        }
        if ($noPrice > 0 && $this->canSeeMoney) {
            $insights[] = ['tone' => 'info', 'title' => $noPrice . ' bahan belum punya harga beli', 'body' => 'Valuasi persediaan belum lengkap.', 'action' => 'price'];
        }
        if ($noRop > 0) {
            $insights[] = ['tone' => 'info', 'title' => $noRop . ' bahan belum diatur batas minimum', 'body' => 'MRP tidak bisa memberi peringatan restock untuk bahan tersebut.', 'action' => 'norop'];
        }
        if (empty($insights)) {
            $insights[] = ['tone' => 'ok', 'title' => 'Gudang dalam kondisi sehat', 'body' => 'Semua bahan di atas ambang, tidak ada batch mendekati kedaluwarsa.', 'action' => null];
        }

        $verdict = $empty > 0 ? 'kritis' : (($critical > 0 || count($expiring) > 0 || $noRop > 0) ? 'perhatian' : 'sehat');

        // ===== S1: peran gudang TIDAK menerima angka rupiah =====
        if (!$this->canSeeMoney) {
            foreach ($rows as &$r) { $r['price'] = 0.0; $r['value'] = 0.0; $r['suggest_cost'] = 0.0; $r['used_val'] = 0.0; }
            unset($r);
            foreach ($catalog as &$r) { $r['price'] = 0.0; $r['value'] = 0.0; $r['suggest_cost'] = 0.0; $r['used_val'] = 0.0; }
            unset($r);
            foreach ($restock as &$r) { $r['price'] = 0.0; $r['value'] = 0.0; $r['suggest_cost'] = 0.0; }
            unset($r);
            foreach ($movers as &$mv) { $mv['value'] = 0.0; }
            unset($mv);
            foreach ($expiring as &$e) { $e['value'] = 0.0; }
            unset($e);
            foreach ($pendingList as &$p) { $p['estimate'] = 0.0; }
            unset($p);
            $composition = [];
            $topSuppliers = [];
            $totalValue = $netValue = $reservedValue = $restockCost = 0.0;
            $pendingValue = $incomingValue = $monthValue = $expireValue = $idleValue = 0.0;
            $inVal = $outVal = 0.0;
        }

        return view('livewire.admin.inventory-dashboard', [
            'stats' => [
                'value' => round($totalValue, 2),
                'net_value' => round($netValue, 2),
                'reserved_value' => round($reservedValue, 2),
                'sku' => $sku,
                'critical' => $critical,
                'empty' => $empty,
                'low' => $low,
                'over' => $over,
                'no_rop' => $noRop,
                'no_price' => $noPrice,
                'restock_cost' => round($restockCost, 2),
                'pending_pr' => count($pendingList),
                'pending_value' => round($pendingValue, 2),
                'incoming_pr' => count($approvedPrs),
                'incoming_value' => round($incomingValue, 2),
                'month_count' => $monthCount,
                'month_value' => round($monthValue, 2),
                'expire_value' => round($expireValue, 2),
                'idle_value' => round($idleValue, 2),
                'idle_total' => $idleTotal,
                'in_qty' => round($inQty, 2),
                'out_qty' => round($outQty, 2),
                'in_val' => round($inVal, 2),
                'out_val' => round($outVal, 2),
            ],
            'verdict' => $verdict,
            'insights' => $insights,
            'restock' => array_slice($restock, 0, 8),
            'restock_total' => count($restock),
            'pending' => array_slice($pendingList, 0, 6),
            'series' => $series,
            'peak' => $peak,
            'composition' => $composition,
            'movers' => $movers,
            'mover_source' => $moverSource,
            'idle' => $idle,
            'expiring' => $expiring,
            'suppliers' => $topSuppliers,
            'catalog' => $catalog,
            'catalog_total' => $catalogTotal,
            'timephased' => $timephased,
            'canSeeMoney' => $this->canSeeMoney,
            'categories' => $categories->map(fn($c) => ['id' => $c->id, 'name' => (string) $c->name])->values()->all(),
            'has_filter' => $term !== '' || $this->categoryFilter !== 'all' || $this->statusFilter !== 'all',
        ]);
    }
}