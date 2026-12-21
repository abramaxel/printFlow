<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\{Material, Supplier, PurchaseRequest, PurchaseReceipt, PurchaseReceiptItem};
use App\Services\MrpEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

#[Layout('components.layouts.admin')]
#[Title('Penerimaan Barang')]
class GoodsReceipt extends Component
{
    use WithFileUploads;

    public $supplier_id = '';
    public $receipt_date = '';
    public $supplier_doc_number = '';
    public $purchase_request_id = '';
    public $notes = '';
    public $items = [];
    public $delivery_note_file;
    public $invoice_file;

    public string $historySearch = '';

    protected $rules = [
        'supplier_id'          => 'required|exists:suppliers,id',
        'receipt_date'         => 'required|date',
        'supplier_doc_number'  => 'nullable|string|max:100',
        'purchase_request_id'  => 'nullable|exists:purchase_requests,id',
        'notes'                => 'nullable|string|max:500',
        'delivery_note_file'   => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        'invoice_file'         => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        'items'                => 'required|array|min:1',
        'items.*.material_id'  => 'required|exists:materials,id',
        'items.*.quantity'     => 'required|numeric|min:0.01',
        'items.*.unit_cost'    => 'required|numeric|min:0',
        'items.*.expiry_date'  => 'nullable|date',
        'items.*.accepted'     => 'required|numeric|min:0',
        'items.*.rejection_reason_code' => 'nullable|string|max:40',
        'items.*.rejection_reason'      => 'nullable|string|max:255',
    ];

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'admin', 'produksi', 'production'], true)) {
            abort(403, 'Halaman penerimaan barang hanya untuk staf gudang/produksi dan owner.');
        }

        $this->receipt_date = now()->format('Y-m-d');
        $this->addItem();

        $prId = (int) (request()->query('pr_id') ?? request()->query('pr') ?? 0);
        if ($prId > 0) $this->fillFromPr($prId, false);
    }

    /** Harga BELI, bukan harga jual (T4-17). */
    private function priceOf(?Material $m): float
    {
        if (!$m) return 0.0;
        foreach (['purchase_price', 'price_per_m2'] as $k) {
            $v = (float) ($m->{$k} ?? 0);
            if ($v > 0) return $v;
        }
        return 0.0;
    }

    private function defaultExpiry(?Material $m): string
    {
        $days = (int) ($m->shelf_life_days ?? 0);
        return $days > 0 ? now()->addDays($days)->format('Y-m-d') : '';
    }

    public function addItem(): void
    {
        $this->items[] = [
            'material_id' => '', 'quantity' => 1, 'accepted' => 1, 'unit_cost' => 0,
            'expiry_date' => '', 'rejection_reason_code' => '', 'rejection_reason' => '',
        ];
    }

    public function removeItem($index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        if (count($this->items) === 0) $this->addItem();
    }

    /** UC-16: hanya PR approved / partially_received; pra-isi SISA belum diterima. */
    public function fillFromPr($id, bool $scroll = true): void
    {
        $pr = PurchaseRequest::with('material')->find($id);
        if (!$pr || !in_array($pr->status, ['approved', 'partially_received'], true)) {
            $this->purchase_request_id = '';   // batalkan pilihan: PR ini tidak boleh dipakai
            session()->flash('gr_error', 'PR belum disetujui atau sudah selesai. Penerimaan hanya untuk PR approved / partially_received.');
            return;
        }

        $m = $pr->material;
        $target = (float) ($pr->approved_quantity ?? $pr->requested_quantity);
        $remaining = max(0, round($target - (float) $pr->received_quantity, 4));
        $qty = $remaining > 0 ? $remaining : $target;

        $this->purchase_request_id = $pr->id;
        $this->items = [[
            'material_id' => $pr->material_id,
            'quantity'    => $qty,
            'accepted'    => $qty,
            'unit_cost'   => $this->priceOf($m),
            'expiry_date' => $this->defaultExpiry($m),
            'rejection_reason_code' => '',
            'rejection_reason' => '',
        ]];

        if (!$this->supplier_doc_number) {
            $this->supplier_doc_number = 'SJ-' . $pr->pr_number;
        }

        $this->resetErrorBag();
        if ($scroll) $this->dispatch('gr-scroll-to-form');
    }

    public function updatedPurchaseRequestId($value): void
    {
        if ($value) $this->fillFromPr($value);
    }

    public function updatedItems($value, $key): void
    {
        $key = (string) $key;
        $parts = explode('.', $key);
        $idx = (int) ($parts[1] ?? 0);
        if (!isset($this->items[$idx])) return;

        if (str_ends_with($key, '.material_id')) {
            $m = Material::find($this->items[$idx]['material_id'] ?? null);
            if (!$m) return;
            $this->items[$idx]['unit_cost'] = $this->priceOf($m);
            if (empty($this->items[$idx]['expiry_date'])) {
                $this->items[$idx]['expiry_date'] = $this->defaultExpiry($m);
            }
        }

        if (str_ends_with($key, '.quantity')) {
            $qty = (float) str_replace(',', '.', (string) $value);
            if ((float) ($this->items[$idx]['accepted'] ?? 0) > $qty) {
                $this->items[$idx]['accepted'] = $qty;
            }
        }
    }

    /** T-7: Terima Semua Sesuai. */
    public function acceptLine(int $index): void
    {
        if (!isset($this->items[$index])) return;
        $this->items[$index]['accepted'] = (float) $this->items[$index]['quantity'];
        $this->items[$index]['rejection_reason_code'] = '';
        $this->items[$index]['rejection_reason'] = '';
    }

    public function acceptAllLines(): void
    {
        foreach (array_keys($this->items) as $i) $this->acceptLine($i);
        session()->flash('gr_success', 'Semua baris diisi diterima penuh. Periksa fisik sebelum menyimpan.');
    }

    public function rejectionReasons(): array
    {
        return PurchaseReceiptItem::REJECTION_REASONS;
    }

    public function save()
    {
        $this->validate();

        $mrp = app(MrpEngine::class);

        try {
            $receipt = DB::transaction(function () use ($mrp) {
                $pr = $this->purchase_request_id ? PurchaseRequest::find($this->purchase_request_id) : null;
                if ($pr && !in_array($pr->status, ['approved', 'partially_received'], true)) {
                    throw new \RuntimeException('PR belum disetujui atau sudah selesai.');
                }

                $dnPath  = $this->delivery_note_file ? $this->delivery_note_file->store('purchase-receipts', 'public') : null;
                $invPath = $this->invoice_file ? $this->invoice_file->store('purchase-receipts', 'public') : null;

                $acceptedTotal = 0.0; $receivedTotal = 0.0;
                foreach ($this->items as $it) {
                    $acceptedTotal += (float) $it['accepted'] * (float) $it['unit_cost'];
                    $receivedTotal += (float) $it['quantity'] * (float) $it['unit_cost'];
                }

                $receipt = PurchaseReceipt::create([
                    'bpb_number'          => PurchaseReceipt::generateBpbNumber(),
                    'supplier_id'         => $this->supplier_id,
                    'purchase_request_id' => $pr?->id,
                    'supplier_doc_number' => $this->supplier_doc_number ?: null,
                    'receipt_date'        => $this->receipt_date,
                    'delivery_note_file'  => $dnPath,
                    'invoice_file'        => $invPath,
                    'total_cost'          => round($acceptedTotal, 2),
                    'supplier_invoice_total' => round($receivedTotal, 2),
                    'acknowledged_total'  => round($acceptedTotal, 2),
                    'claim_note'          => $receivedTotal > $acceptedTotal
                        ? 'Selisih faktur atas barang ditolak: Rp ' . number_format($receivedTotal - $acceptedTotal, 2, ',', '.')
                        : null,
                    'status'              => 'completed',
                    'received_by'         => auth()->id(),
                    'notes'               => $this->notes ?: null,
                ]);

                foreach ($this->items as $i => $it) {
                    $material = Material::findOrFail($it['material_id']);
                    $prForItem = ($pr && (int) $pr->material_id === (int) $material->id) ? $pr->id : null;

                    // Baris BPB dibuat DULU agar service bisa mencatat hasil pemeriksaan padanya
                    $line = PurchaseReceiptItem::create([
                        'purchase_receipt_id' => $receipt->id,
                        'purchase_request_id' => $prForItem,
                        'material_id'         => $material->id,
                        'quantity'            => (float) $it['quantity'],
                        'unit'                => $material->unit,
                        'unit_cost'           => (float) $it['unit_cost'],
                        'total_cost'          => round((float) $it['accepted'] * (float) $it['unit_cost'], 2),
                        'expiry_date'         => !empty($it['expiry_date']) ? $it['expiry_date'] : null,
                        'is_outside_pr'       => $prForItem === null,
                    ]);

                    // UC-16: hanya diterima baik yang masuk stok/batch/mutasi.
                    // Status PR diurus service (partially_received / received), bukan dipaksa di sini.
                    $mrp->receiveMaterial(
                        $material,
                        (float) $it['quantity'],
                        (float) $it['accepted'],
                        (float) $it['unit_cost'],
                        [
                            'receipt_date'          => $this->receipt_date,
                            'expiry_date'           => !empty($it['expiry_date']) ? $it['expiry_date'] : null,
                            'rejection_reason_code' => $it['rejection_reason_code'] ?: null,
                            'rejection_reason'      => $it['rejection_reason'] ?: null,
                            'purchase_request_id'   => $prForItem,
                            'receipt_item_id'       => $line->id,
                            'reference_type'        => 'PurchaseReceipt',
                            'reference_id'          => $receipt->id,
                            'idempotency_key'       => 'gr:' . $receipt->id . ':' . $i,
                            'notes'                 => 'Penerimaan ' . $receipt->bpb_number,
                        ]
                    );
                }

                return $receipt;
            });
        } catch (\Throwable $e) {
            session()->flash('gr_error', 'Gagal menyimpan penerimaan: ' . $e->getMessage());
            return;
        }

        session()->flash('gr_success', 'Penerimaan ' . $receipt->bpb_number . ' tercatat. Hanya barang diterima baik yang masuk stok.');
        return redirect()->route('admin.goods-receipt');
    }

    private function docUrl(?string $path): ?string
    {
        if (!$path) return null;
        $d = \Illuminate\Support\Facades\Storage::disk('public');
        return $d->exists($path) ? $d->url($path) : null;
    }

    public function render()
    {
        $materials = Material::where('is_active', true)->orderBy('name')->get();
        $catalog = [];
        foreach ($materials as $m) {
            $catalog[$m->id] = [
                'name'  => (string) $m->name,
                'unit'  => (string) ($m->unit ?? 'm²'),
                'price' => $this->priceOf($m),
                'net'   => (float) $m->n,
                'min'   => (float) ($m->minimum_stock ?? 0),
                'shelf' => (int) ($m->shelf_life_days ?? 0),
                'batch' => (bool) ($m->is_batch_tracked ?? false),
            ];
        }

        $approvedRaw = PurchaseRequest::with(['material', 'approver', 'requester'])
            ->whereIn('status', ['approved', 'partially_received'])
            ->orderByRaw('needed_by_date IS NULL, needed_by_date ASC')
            ->latest('approved_at')
            ->get();

        $approved = [];
        $approvedValue = 0.0;
        foreach ($approvedRaw as $pr) {
            $m = $pr->material;
            $net = $m ? (float) $m->n : 0.0;
            $target = (float) ($pr->approved_quantity ?? $pr->requested_quantity);
            $qty = max(0, round($target - (float) $pr->received_quantity, 4));
            $price = $this->priceOf($m);
            $est = (float) $pr->estimated_cost > 0 ? (float) $pr->estimated_cost : round($qty * $price, 2);
            $approvedValue += $est;
            $lead = max(0, (int) ($m->lead_time_days ?? 3));

            $approved[] = [
                'id'        => $pr->id,
                'number'    => (string) $pr->pr_number,
                'material'  => $m->name ?? 'Bahan dihapus',
                'unit'      => (string) ($pr->unit ?: ($m->unit ?? 'm²')),
                'qty'       => $qty,
                'price'     => $price,
                'estimate'  => $est,
                'net'       => $net,
                'min'       => (float) ($m->minimum_stock ?? 0),
                'after'     => round($net + $qty, 4),
                'urgency'   => (string) $pr->urgency,
                'approver'  => $pr->approver?->name ?? 'Owner',
                'approved'  => $pr->approved_at?->format('d M Y, H:i'),
                'needed'    => $pr->needed_by_date?->format('d M Y'),
                'overdue'   => $pr->needed_by_date ? $pr->needed_by_date->isPast() : false,
                'lead'      => $lead,
                'requester' => $pr->requester?->name ?? 'Sistem / MRP',
            ];
        }

        $monthCount = (int) PurchaseReceipt::whereYear('receipt_date', now()->year)->whereMonth('receipt_date', now()->month)->count();
        $monthValue = (float) PurchaseReceipt::whereYear('receipt_date', now()->year)->whereMonth('receipt_date', now()->month)->sum('total_cost');

        $expiring = 0;
        if (Schema::hasTable('material_batches')) {
            $warnDays = \App\Models\SystemParameter::int('expiry_warning_days', 30);
            $expiring = (int) DB::table('material_batches')
                ->where('status', 'active')
                ->where('remaining_quantity', '>', 0)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', now()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays($warnDays)->toDateString())
                ->count();
        }

        $lines = [];
        $grand = 0.0;
        foreach ($this->items as $i => $it) {
            $c = $catalog[$it['material_id']] ?? null;
            $qty = (float) ($it['quantity'] ?? 0);
            $acc = (float) ($it['accepted'] ?? 0);
            $cost = (float) ($it['unit_cost'] ?? 0);
            $sub = round($acc * $cost, 2);
            $grand += $sub;
            $lines[] = [
                'index' => $i,
                'name'  => $c['name'] ?? null,
                'unit'  => $c['unit'] ?? 'unit',
                'qty'   => $qty,
                'accepted' => $acc,
                'rejected' => round($qty - $acc, 4),
                'cost'  => $cost,
                'sub'   => $sub,
                'net'   => $c['net'] ?? 0,
                'min'   => $c['min'] ?? 0,
                'after' => round(($c['net'] ?? 0) + $acc, 4),
                'batch' => $c['batch'] ?? false,
            ];
        }

        $term = trim($this->historySearch);
        $receipts = PurchaseReceipt::with(['supplier', 'items.material', 'receiver'])
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . mb_strtolower($term) . '%';
                $q->where(function ($w) use ($like) {
                    $w->whereRaw('LOWER(bpb_number) LIKE ?', [$like])
                      ->orWhereRaw('LOWER(coalesce(supplier_doc_number,\'\')) LIKE ?', [$like])
                      ->orWhereHas('supplier', fn($s) => $s->whereRaw('LOWER(name) LIKE ?', [$like]));
                });
            })
            ->latest('receipt_date')->latest('id')->limit(12)->get();

        $history = [];
        foreach ($receipts as $r) {
            $history[] = [
                'id'       => $r->id,
                'bpb'      => (string) $r->bpb_number,
                'date'     => $r->receipt_date ? Carbon::parse($r->receipt_date)->format('d M Y') : '-',
                'supplier' => $r->supplier->name ?? '-',
                'doc'      => (string) ($r->supplier_doc_number ?? ''),
                'total'    => (float) $r->total_cost,
                'receiver' => $r->receiver->name ?? '-',
                'sj' => $this->docUrl($r->delivery_note_file),
                'fak' => $this->docUrl($r->invoice_file),
                'items'    => $r->items->map(fn($it) => [
                    'name' => $it->material->name ?? '-',
                    'qty'  => (float) ($it->quantity_accepted ?? $it->quantity),
                    'rejected' => (float) ($it->quantity_rejected ?? 0),
                    'unit' => (string) $it->unit,
                    'batch' => (string) ($it->batch_number ?? ''),
                ])->all(),
            ];
        }

        return view('livewire.admin.goods-receipt', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']),
            'catalog'   => $catalog,
            'approved'  => $approved,
            'history'   => $history,
            'lines'     => $lines,
            'grand'     => round($grand, 2),
            'rejectionReasons' => $this->rejectionReasons(),
            'stats'     => [
                'approved' => count($approved),
                'approved_value' => round($approvedValue, 2),
                'month_count' => $monthCount,
                'month_value' => round($monthValue, 2),
                'expiring' => $expiring,
            ],
        ]);
    }
}