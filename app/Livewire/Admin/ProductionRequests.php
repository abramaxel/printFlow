<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Material;
use App\Models\Order;
use App\Models\PurchaseRequest;
use App\Models\DecisionOverride;
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Layout('components.layouts.admin')]
#[Title('Ajukan Purchase Request')]
class ProductionRequests extends Component
{
    use WithPagination;

    public string $materialQuery = '';
    public array $materialMatches = [];
    public ?int $materialId = null;
    public array $picked = [];

    public string $quantity = '';
    public string $urgency = 'warning';
    public string $neededBy = '';
    public string $reason = 'Kebutuhan produksi';
    public string $notes = '';

    /** UC-13: PR dobel = peringatan + alasan, tetap boleh. */
    public string $duplicateReason = '';
    public ?int $duplicateFor = null;

    public string $statusFilter = 'all';
    public array $orderContext = [];

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'produksi', 'production'], true)) {
            abort(403, 'Halaman pengajuan PR hanya untuk tim produksi/gudang dan owner.');
        }

        $this->neededBy = now()->addDays(3)->toDateString();

        if ($oid = (int) request('order', 0)) $this->loadOrderContext($oid);
        if ($mid = (int) request('material', 0)) $this->selectMaterial($mid);
    }

    /** N = U - R, bukan S - R. */
    private function net(Material $m): float
    {
        return (float) $m->n;
    }

    private function priceOf(Material $m): float
    {
        return (float) ($m->purchase_price ?: $m->price_per_m2 ?: 0);
    }

    /** Saran mengikuti ROP*, kekurangan agregat, MOQ, dan kelipatan. */
    private function suggest(Material $m): float
    {
        $n = $m->n;
        $rop = $m->calculateRop();
        $scheduled = app(\App\Services\MrpEngine::class)->scheduledArrival($m->id);
        $netShortage = D::max(0, D::sub(D::sub($m->aggregate_shortage, $n), $scheduled));

        $base = D::isPos($netShortage) ? $netShortage : D::max(0, D::sub($rop, $n));
        if (!D::isPos($base)) $base = D::max($m->minimum_stock, 1);

        $sized = $m->applyLotSizing($base);
        if (strtolower((string) $m->unit) === 'pcs') $sized = D::ceilToInt($sized);

        return (float) $sized;
    }

    /** Urgensi = sumbu terpisah dari status bahan. */
    private function urgencyFor(Material $m): string
    {
        return $m->procurement_urgency;
    }

    private function duplicateCount(int $materialId): int
    {
        return PurchaseRequest::where('material_id', $materialId)
            ->whereIn('status', ['pending', 'approved', 'partially_received'])
            ->count();
    }

    private function pendingMap()
    {
        return PurchaseRequest::where('status', 'pending')
            ->get(['id', 'material_id', 'pr_number', 'requested_by', 'created_at'])
            ->keyBy('material_id');
    }

    private function recordHistory(PurchaseRequest $pr, string $action, ?string $from, ?string $reason = null, array $context = []): void
    {
        if (!Schema::hasTable('purchase_request_histories')) return;

        DB::table('purchase_request_histories')->insert([
            'purchase_request_id' => $pr->id,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $pr->status,
            'actor_id' => auth()->id(),
            'actor_role' => auth()->user()?->role ?? 'system',
            'reason' => $reason,
            'context_json' => empty($context) ? null : json_encode($context),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Kebutuhan pesanan dari ledakan BOM, bukan luas mentah. */
    private function loadOrderContext(int $orderId): void
    {
        $order = Order::with('items')->find($orderId);
        if (!$order) return;

        $req = app(\App\Services\MrpEngine::class)->calculateOrderRequirements($order);
        if ($req->isEmpty()) return;

        $need = [];
        foreach ($req as $r) $need[(int) $r['material_id']] = (float) $r['total_needed'];

        $materials = Material::whereIn('id', array_keys($need))->get()->keyBy('id');
        $pending = $this->pendingMap();

        $rows = [];
        $lowCount = 0;
        $actionable = 0;

        foreach ($need as $mid => $qty) {
            $m = $materials[$mid] ?? null;
            if (!$m) continue;

            $net = $this->net($m);
            $rop = (float) $m->calculateRop();
            $low = $net <= $rop || $qty > $net;
            if ($low) $lowCount++;

            $pr = $pending[$mid] ?? null;
            if ($low && !$pr) $actionable++;

            $rows[] = [
                'id' => $m->id,
                'name' => (string) $m->name,
                'unit' => (string) ($m->unit ?? 'm²'),
                'need' => round($qty, 4),
                'net' => $net,
                'min' => (float) ($m->minimum_stock ?? 0),
                'rop' => $rop,
                'gap' => round(max(0, $qty - $net), 4),
                'suggest' => $this->suggest($m),
                'urgency' => $this->urgencyFor($m),
                'low' => $low,
                'pending' => (bool) $pr,
                'pr_id' => $pr?->id,
                'pr_number' => $pr?->pr_number,
                'pr_by_me' => $pr ? (int) $pr->requested_by === (int) auth()->id() : false,
            ];
        }

        usort($rows, fn($a, $b) => [$b['low'] ? 1 : 0, $b['gap']] <=> [$a['low'] ? 1 : 0, $a['gap']]);

        $this->orderContext = [
            'id' => $order->id,
            'invoice' => (string) $order->invoice_number,
            'status' => (string) $order->status,
            'deadline' => $order->deadline_date?->format('d M Y'),
            'rows' => $rows,
            'low_count' => $lowCount,
            'actionable' => $actionable,
        ];
    }

    public function updatedMaterialQuery($value): void
    {
        $this->materialMatches = [];
        $q = trim((string) $value);
        if (mb_strlen($q) < 2) return;

        $like = '%' . mb_strtolower($q) . '%';
        $this->materialMatches = Material::where('is_active', true)
            ->whereRaw('LOWER(name) LIKE ?', [$like])
            ->orderBy('name')->limit(6)->get()
            ->map(fn($m) => [
                'id' => $m->id,
                'name' => (string) $m->name,
                'unit' => (string) ($m->unit ?? 'm²'),
                'net' => $this->net($m),
                'min' => (float) ($m->minimum_stock ?? 0),
            ])->all();
    }

    public function selectMaterial($id): void
    {
        $m = Material::find($id);
        if (!$m) return;

        $dup = $this->duplicateCount($m->id);
        if ($dup > 0) {
            $this->duplicateFor = (int) $m->id;
            session()->flash('pr_warning', 'Bahan ' . $m->name . ' sudah punya ' . $dup . ' PR aktif. Pengajuan ganda tetap boleh dengan alasan.');
        } else {
            $this->duplicateFor = null;
            $this->duplicateReason = '';
        }

        $this->materialId = $m->id;
        $this->picked = [
            'id' => $m->id,
            'name' => (string) $m->name,
            'unit' => (string) ($m->unit ?? 'm²'),
            'stock' => (float) $m->stock,
            'reserved' => (float) $m->stock_reserved,
            'net' => $this->net($m),
            'min' => (float) ($m->minimum_stock ?? 0),
            'max' => (float) ($m->maximum_stock ?? 0),
            'price' => $this->priceOf($m),
            'lead' => (int) ($m->lead_time_days ?? 3),
        ];

        $this->quantity = (string) $this->suggest($m);
        $this->urgency = $this->urgencyFor($m);
        $this->neededBy = now()->addDays(max(1, (int) ($m->lead_time_days ?? 3)))->toDateString();
        $this->reason = D::isPos($m->aggregate_shortage) ? 'Kekurangan bahan batch produksi' : 'ROP trigger';

        if (!empty($this->orderContext['invoice'])) {
            $this->notes = 'Kebutuhan untuk pesanan ' . $this->orderContext['invoice'] . '.';
        }

        $this->materialQuery = '';
        $this->materialMatches = [];
        $this->resetErrorBag(['materialId', 'quantity']);

        $this->dispatch('pr-scroll-to-form');
    }

    public function clearMaterial(): void
    {
        $this->materialId = null;
        $this->picked = [];
        $this->quantity = '';
        $this->materialQuery = '';
        $this->materialMatches = [];
        $this->duplicateFor = null;
        $this->duplicateReason = '';
    }

    public function useSuggested(): void
    {
        $m = Material::find($this->materialId);
        if ($m) $this->quantity = (string) $this->suggest($m);
        $this->dispatch('pr-scroll-to-form');
    }

    private function store(Material $m, float $qty, string $urgency, string $reason, ?string $neededBy, string $notes, ?string $dupReason = null): PurchaseRequest
    {
        $dup = $this->duplicateCount($m->id);

        $pr = DB::transaction(function () use ($m, $qty, $urgency, $reason, $neededBy, $notes, $dup, $dupReason) {
            $pr = PurchaseRequest::create([
                'pr_number' => PurchaseRequest::generatePrNumber(),
                'material_id' => $m->id,
                'requested_quantity' => $qty,
                'unit' => (string) ($m->unit ?? 'm²'),
                'estimated_cost' => round($qty * $this->priceOf($m), 2),
                'urgency' => $urgency,
                'reason' => mb_substr($reason, 0, 255),
                'status' => 'pending',
                'requested_by' => auth()->id(),
                'needed_by_date' => $neededBy ?: null,
                'has_override' => $dup > 0,
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $this->recordHistory($pr, 'create', null, $dupReason, ['duplicate_count' => $dup]);

            if ($dup > 0 && trim((string) $dupReason) !== '') {
                DecisionOverride::record(
                    'purchase', 'PurchaseRequest', $pr->id, 'DUPLICATE_PR',
                    'Pengajuan ganda untuk bahan yang sama.', $dupReason,
                    ['duplicate_count' => $dup, 'material_id' => $m->id]
                );
            }

            return $pr;
        });

        return $pr;
    }

    private function refreshContext(): void
    {
        if (!empty($this->orderContext['id'])) {
            $this->loadOrderContext((int) $this->orderContext['id']);
        }
    }

    public function createRequest(): void
    {
        $this->validate([
            'materialId' => 'required|integer|exists:materials,id',
            'quantity' => 'required|numeric|min:0.0001',
            'urgency' => 'required|in:critical,warning,normal',
            'neededBy' => 'nullable|date',
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
            'duplicateReason' => 'nullable|string|max:255',
        ], [
            'materialId.required' => 'Pilih bahan baku yang ingin diajukan.',
            'quantity.required' => 'Jumlah yang diminta wajib diisi.',
            'quantity.numeric' => 'Jumlah harus berupa angka.',
            'quantity.min' => 'Jumlah harus lebih dari 0.',
        ]);

        $m = Material::find($this->materialId);
        if (!$m) { $this->addError('materialId', 'Bahan tidak ditemukan.'); return; }

        $dup = $this->duplicateCount($m->id);
        if ($dup > 0 && trim($this->duplicateReason) === '') {
            $this->duplicateFor = (int) $m->id;
            session()->flash('pr_warning', 'Bahan ini sudah punya ' . $dup . ' PR aktif. Isi alasan pengajuan ganda untuk melanjutkan.');
            return;
        }

        try {
            $pr = $this->store(
                $m,
                round((float) $this->quantity, 4),
                $this->urgency,
                (string) $this->reason,
                $this->neededBy,
                trim($this->notes),
                $dup > 0 ? trim($this->duplicateReason) : null
            );
        } catch (\Throwable $e) {
            session()->flash('pr_error', 'Gagal mengajukan PR: ' . $e->getMessage());
            return;
        }

        $this->clearMaterial();
        $this->notes = '';
        $this->reason = 'Kebutuhan produksi';
        $this->urgency = 'warning';
        $this->neededBy = now()->addDays(3)->toDateString();

        $this->refreshContext();
        session()->flash('pr_success', 'PR ' . $pr->pr_number . ' diajukan. Menunggu persetujuan owner.');
        $this->resetPage();
    }

    public function quickRequest($materialId): void
    {
        $m = Material::find($materialId);
        if (!$m) return;

        if ($this->duplicateCount($m->id) > 0) {
            session()->flash('pr_warning', 'Bahan ' . $m->name . ' sudah punya PR aktif. Gunakan formulir untuk mengajukan ganda dengan alasan.');
            return;
        }

        try {
            $pr = $this->store(
                $m,
                $this->suggest($m),
                $this->urgencyFor($m),
                D::isPos($m->aggregate_shortage) ? 'Kekurangan bahan batch produksi' : 'ROP trigger',
                now()->addDays(max(1, (int) ($m->lead_time_days ?? 3)))->toDateString(),
                'Diajukan dari panel alert produksi.'
            );
        } catch (\Throwable $e) {
            session()->flash('pr_error', 'Gagal mengajukan: ' . $e->getMessage());
            return;
        }

        $this->refreshContext();
        session()->flash('pr_success', 'PR ' . $pr->pr_number . ' untuk ' . $m->name . ' diajukan.');
        $this->resetPage();
    }

    /** S4: pengajuan massal = per bahan. Satu gagal tidak membatalkan yang lain. */
    public function requestAllCritical(): void
    {
        $created = 0;
        $skipped = 0;
        $failed = [];

        foreach (Material::where('is_active', true)->orderBy('id')->get() as $m) {
            if (!in_array($m->stock_status, ['mendesak', 'peringatan'], true)) continue;

            if ($this->duplicateCount($m->id) > 0) { $skipped++; continue; }

            try {
                $this->store(
                    $m,
                    $this->suggest($m),
                    $this->urgencyFor($m),
                    D::isPos($m->aggregate_shortage) ? 'Kekurangan bahan batch produksi' : 'ROP trigger',
                    now()->addDays(max(1, (int) ($m->lead_time_days ?? 3)))->toDateString(),
                    'Pengajuan massal dari panel alert produksi.'
                );
                $created++;
            } catch (\Throwable $e) {
                $failed[] = $m->name . ': ' . $e->getMessage();
            }
        }

        $this->refreshContext();

        $msg = $created > 0
            ? $created . ' PR diajukan ke owner.'
            : 'Tidak ada pengajuan baru.';
        if ($skipped > 0) $msg .= ' ' . $skipped . ' bahan dilewati (sudah punya PR aktif).';
        if (!empty($failed)) $msg .= ' Gagal: ' . implode('; ', $failed);

        session()->flash($created > 0 ? 'pr_success' : 'pr_warning', $msg);
        $this->resetPage();
    }

    /** Pembatalan wajib alasan (PR-05) dan tercatat. */
    public function cancelRequest($id, ?string $reason = null): void
    {
        $pr = PurchaseRequest::where('status', 'pending')->where('requested_by', auth()->id())->find($id);
        if (!$pr) {
            session()->flash('pr_warning', 'PR tidak dapat dibatalkan (sudah diproses atau bukan pengajuan Anda).');
            return;
        }

        $reason = trim((string) $reason);
        if ($reason === '') {
            session()->flash('pr_error', 'Alasan pembatalan wajib diisi.');
            return;
        }

        try {
            DB::transaction(function () use ($pr, $reason) {
                $from = $pr->status;
                $pr->forceFill([
                    'status' => 'cancelled',
                    'cancellation_reason' => $reason,
                ])->save();
                $this->recordHistory($pr, 'cancel', $from, $reason);
            });
        } catch (\Throwable $e) {
            session()->flash('pr_error', 'Gagal membatalkan: ' . $e->getMessage());
            return;
        }

        $this->refreshContext();
        session()->flash('pr_success', 'PR ' . $pr->pr_number . ' dibatalkan. Alasan tercatat.');
    }

    public function setStatusFilter(string $v): void
    {
        $this->statusFilter = $v;
        $this->resetPage();
    }

    public function render()
    {
        $pending = $this->pendingMap();
        $myId = (int) auth()->id();

        $alerts = [];
        $actionable = 0;
        $pendingAlerts = 0;

        foreach (Material::where('is_active', true)->orderBy('name')->get() as $m) {
            $net = $this->net($m);
            $rop = (float) $m->calculateRop();
            if ($net > $rop) continue;

            $pr = $pending[$m->id] ?? null;
            if ($pr) { $pendingAlerts++; } else { $actionable++; }

            $alerts[] = [
                'id' => $m->id,
                'name' => (string) $m->name,
                'unit' => (string) ($m->unit ?? 'm²'),
                'net' => $net,
                'min' => (float) ($m->minimum_stock ?? 0),
                'rop' => $rop,
                'status' => $m->stock_status,
                'stock' => (float) $m->stock,
                'reserved' => (float) $m->stock_reserved,
                'suggest' => $this->suggest($m),
                'urgency' => $this->urgencyFor($m),
                'price' => $this->priceOf($m),
                'lead' => (int) ($m->lead_time_days ?? 3),
                'pending' => (bool) $pr,
                'pr_id' => $pr?->id,
                'pr_number' => $pr?->pr_number,
                'pr_by_me' => $pr ? (int) $pr->requested_by === $myId : false,
                'pr_since' => $pr?->created_at?->format('d M Y, H:i'),
                'ratio' => $rop > 0 ? max(0, min(100, (int) round(max(0, $net) / $rop * 100))) : 0,
            ];
        }

        usort($alerts, function ($a, $b) {
            $ra = $a['pending'] ? 1 : 0;
            $rb = $b['pending'] ? 1 : 0;
            if ($ra !== $rb) return $ra <=> $rb;
            return [$a['net'] <= 0 ? 0 : 1, $a['net']] <=> [$b['net'] <= 0 ? 0 : 1, $b['net']];
        });

        $agg = PurchaseRequest::selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved")
            ->selectRaw("SUM(CASE WHEN status='partially_received' THEN 1 ELSE 0 END) as partial")
            ->selectRaw("SUM(CASE WHEN status='received' THEN 1 ELSE 0 END) as received")
            ->selectRaw("SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->selectRaw("SUM(CASE WHEN status='pending' THEN estimated_cost ELSE 0 END) as pending_value")
            ->first();

        $approvedRaw = PurchaseRequest::with(['material', 'approver', 'requester'])
            ->whereIn('status', ['approved', 'partially_received'])
            ->orderByRaw('needed_by_date IS NULL, needed_by_date ASC')
            ->latest('approved_at')
            ->get();

        $incoming = [];
        $incomingValue = 0.0;

        foreach ($approvedRaw as $pr) {
            $m = $pr->material;
            $net = $m ? $this->net($m) : 0.0;
            $target = (float) ($pr->approved_quantity ?? $pr->requested_quantity);
            $qty = max(0, round($target - (float) $pr->received_quantity, 4));
            $price = $m ? $this->priceOf($m) : 0.0;
            $est = (float) $pr->estimated_cost > 0 ? (float) $pr->estimated_cost : round($qty * $price, 2);
            $incomingValue += $est;
            $lead = max(0, (int) ($m->lead_time_days ?? 3));
            $eta = $pr->estimated_arrival_date
                ? $pr->estimated_arrival_date->format('d M Y')
                : ($pr->approved_at ? $pr->approved_at->copy()->addDays($lead)->format('d M Y') : null);

            $incoming[] = [
                'id' => $pr->id,
                'number' => (string) $pr->pr_number,
                'material' => $m->name ?? 'Bahan dihapus',
                'unit' => (string) ($pr->unit ?: ($m->unit ?? 'm²')),
                'qty' => $qty,
                'estimate' => $est,
                'net' => $net,
                'min' => (float) ($m->minimum_stock ?? 0),
                'after' => round($net + $qty, 4),
                'urgency' => (string) $pr->urgency,
                'status' => (string) $pr->status,
                'approver' => $pr->approver?->name ?? 'Owner',
                'approved' => $pr->approved_at?->format('d M Y, H:i'),
                'needed' => $pr->needed_by_date?->format('d M Y'),
                'overdue' => $pr->needed_by_date ? $pr->needed_by_date->isPast() : false,
                'lead' => $lead,
                'eta' => $eta,
            ];
        }

        $stats = [
            'alerts' => count($alerts),
            'actionable' => $actionable,
            'pending_alerts' => $pendingAlerts,
            'empty' => count(array_filter($alerts, fn($a) => $a['net'] <= 0)),
            'pending' => (int) ($agg->pending ?? 0),
            'approved' => (int) ($agg->approved ?? 0) + (int) ($agg->partial ?? 0),
            'received' => (int) ($agg->received ?? 0),
            'cancelled' => (int) ($agg->cancelled ?? 0),
            'pending_value' => (float) ($agg->pending_value ?? 0),
            'incoming' => count($incoming),
            'incoming_value' => round($incomingValue, 2),
        ];

        $prs = PurchaseRequest::with(['material', 'requester', 'approver'])
            ->when($this->statusFilter !== 'all', function ($q) {
                if ($this->statusFilter === 'approved') $q->whereIn('status', ['approved', 'partially_received']);
                else $q->where('status', $this->statusFilter);
            })
            ->orderByRaw("CASE WHEN status='pending' THEN 0 WHEN status IN ('approved','partially_received') THEN 1 ELSE 2 END")
            ->orderByRaw("CASE WHEN urgency='critical' THEN 0 WHEN urgency='warning' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(10);

        $estimate = 0;
        if ($this->materialId && is_numeric($this->quantity)) {
            $estimate = round((float) $this->quantity * (float) ($this->picked['price'] ?? 0), 2);
        }

        return view('livewire.admin.production-requests', [
            'alerts' => $alerts,
            'stats' => $stats,
            'prs' => $prs,
            'estimate' => $estimate,
            'myId' => $myId,
            'incoming' => $incoming,
            'duplicateFor' => $this->duplicateFor,
        ]);
    }
}