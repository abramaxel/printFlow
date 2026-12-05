<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Material;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\DecisionOverride;
use App\Support\Decimal as D;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

#[Layout('components.layouts.admin')]
#[Title('Manajemen Bahan Baku')]
class Materials extends Component
{
    public string $search = '';
    public string $categoryFilter = 'all';
    public string $statusFilter = 'all';
    public string $sort = 'urgency';

    public bool $createOpen = false;
    public string $cName = '';
    public string $cCode = '';
    public string $cCategory = '';
    public string $cUnit = 'm2';
    public string $cPrice = '';
    public string $cBuy = '';
    public string $cMin = '';
    public string $cMax = '';
    public string $cSafety = '';
    public string $cLead = '3';
    public string $cStock = '';
    public string $cShelf = '';
    public string $cOrderCost = '';
    public string $cHoldRate = '';
    public string $cMoq = '';
    public string $cMultiple = '1';
    public bool $cBatch = false;
    public bool $cActive = true;

    public ?int $editId = null;
    public string $eName = '';
    public string $eCode = '';
    public string $eCategory = '';
    public string $eUnit = 'm2';
    public string $ePrice = '';
    public string $eBuy = '';
    public string $eMin = '';
    public string $eMax = '';
    public string $eSafety = '';
    public string $eLead = '3';
    public string $eShelf = '';
    public string $eOrderCost = '';
    public string $eHoldRate = '';
    public string $eMoq = '';
    public string $eMultiple = '1';
    public bool $eBatch = false;
    public bool $eActive = true;
    public bool $eUnitLocked = false;
    public bool $eBatchLocked = false;

    public ?int $deleteId = null;
    public ?int $detailId = null;
    public string $deactivateReason = '';

    public array $cols = [];
    public array $moveCols = [];
    public bool $hasBatchTable = false;

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'admin', 'produksi', 'production'], true)) {
            abort(403, 'Master bahan baku hanya untuk owner, admin, dan tim gudang.');
        }

        $this->cols = Schema::hasTable('materials') ? Schema::getColumnListing('materials') : [];
        $this->moveCols = Schema::hasTable('material_movements') ? Schema::getColumnListing('material_movements') : [];
        $this->hasBatchTable = Schema::hasTable('material_batches');
    }

    /** Produksi hanya baca; tulis untuk owner/super_admin/admin. */
    private function canWrite(): bool
    {
        return in_array((string) (auth()->user()->role ?? ''), ['owner', 'super_admin', 'admin'], true);
    }

    private function guardWrite(): bool
    {
        if ($this->canWrite()) return true;
        session()->flash('mat_error', 'Peran Anda hanya dapat melihat master bahan. Perubahan memerlukan owner atau admin.');
        return false;
    }

    private function has(string $c): bool
    {
        return in_array($c, $this->cols, true);
    }

    private function unitLabel(string $u): string
    {
        $u = trim($u);
        if ($u === '') return 'm²';
        return str_ireplace(['m2', 'M2'], 'm²', $u);
    }

    private function slugFor(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'bahan';
        $slug = $base;
        $i = 2;
        while (Material::where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }
        return $slug;
    }

    private function hasMovements(int $id): bool
    {
        return DB::table('material_movements')->where('material_id', $id)->exists();
    }

    /* ================= TAMBAH ================= */

    public function openCreate(): void
    {
        if (!$this->guardWrite()) return;

        $this->createOpen = true;
        $this->cName = ''; $this->cCode = ''; $this->cCategory = ''; $this->cUnit = 'm2';
        $this->cPrice = ''; $this->cBuy = ''; $this->cMin = ''; $this->cMax = ''; $this->cSafety = '';
        $this->cLead = '3'; $this->cStock = ''; $this->cShelf = '';
        $this->cOrderCost = ''; $this->cHoldRate = ''; $this->cMoq = ''; $this->cMultiple = '1';
        $this->cBatch = false; $this->cActive = true;
        $this->resetErrorBag();
    }

    public function closeCreate(): void
    {
        $this->createOpen = false;
        $this->resetErrorBag();
    }

    public function saveCreate(): void
    {
        if (!$this->guardWrite()) return;

        $data = $this->validate([
            'cName' => 'required|string|min:2|max:150|unique:materials,name',
            'cCode' => 'nullable|string|max:40',
            'cCategory' => 'required|integer|exists:categories,id',
            'cUnit' => 'required|string|max:20',
            'cPrice' => 'nullable|numeric|min:0|max:100000000',
            'cBuy' => 'nullable|numeric|min:0|max:100000000',
            'cMin' => 'required|numeric|min:0|max:1000000',
            'cMax' => 'nullable|numeric|min:0|max:1000000',
            'cSafety' => 'nullable|numeric|min:0|max:1000000',
            'cLead' => 'required|integer|min:0|max:365',
            'cStock' => 'nullable|numeric|min:0|max:1000000',
            'cShelf' => 'nullable|integer|min:1|max:3650',
            'cOrderCost' => 'nullable|numeric|min:0',
            'cHoldRate' => 'nullable|numeric|min:0|max:1',
            'cMoq' => 'nullable|numeric|min:0',
            'cMultiple' => 'nullable|numeric|min:0',
        ], [
            'cName.required' => 'Nama bahan wajib diisi.',
            'cName.unique' => 'Nama bahan ini sudah terdaftar.',
            'cCategory.required' => 'Divisi produksi wajib dipilih.',
            'cUnit.required' => 'Satuan wajib diisi (m2, pcs, roll, kg).',
            'cMin.required' => 'Batas minimum wajib diisi agar sistem bisa memperingatkan restock.',
            'cLead.required' => 'Lead time wajib diisi.',
            'cHoldRate.max' => 'Tarif simpan berupa pecahan 0–1 (mis. 0.20 untuk 20%).',
        ]);

        if ((float) ($data['cMax'] ?? 0) > 0 && (float) $data['cMax'] < (float) $data['cMin']) {
            $this->addError('cMax', 'Stok maksimum tidak boleh lebih kecil dari batas minimum.');
            return;
        }

        $initial = (float) ($data['cStock'] ?? 0);
        $buy = round((float) ($data['cBuy'] ?? 0), 2);

        try {
            $m = DB::transaction(function () use ($data, $initial, $buy) {
                $fill = [
                    'name' => trim($data['cName']),
                    'category_id' => (int) $data['cCategory'],
                    'stock' => 0,
                    'stock_reserved' => 0,
                    'minimum_stock' => round((float) $data['cMin'], 4),
                ];
                if ($this->has('slug')) $fill['slug'] = $this->slugFor($fill['name']);
                if ($this->has('code')) $fill['code'] = trim((string) ($data['cCode'] ?? '')) ?: null;
                if ($this->has('unit')) $fill['unit'] = trim($data['cUnit']);
                if ($this->has('maximum_stock')) $fill['maximum_stock'] = round((float) ($data['cMax'] ?? 0), 4);
                if ($this->has('safety_stock')) $fill['safety_stock'] = round((float) ($data['cSafety'] ?? 0), 4);
                if ($this->has('lead_time_days')) $fill['lead_time_days'] = (int) $data['cLead'];
                if ($this->has('shelf_life_days')) $fill['shelf_life_days'] = ($data['cShelf'] ?? '') !== '' ? (int) $data['cShelf'] : null;
                if ($this->has('ordering_cost')) $fill['ordering_cost'] = round((float) ($data['cOrderCost'] ?? 0), 2);
                if ($this->has('holding_cost_rate')) $fill['holding_cost_rate'] = round((float) ($data['cHoldRate'] ?? 0), 2);
                if ($this->has('minimum_order_quantity')) $fill['minimum_order_quantity'] = round((float) ($data['cMoq'] ?? 0), 4);
                if ($this->has('order_multiple')) $fill['order_multiple'] = round((float) ($data['cMultiple'] ?? 1), 4) ?: 1;
                if ($this->has('is_batch_tracked')) $fill['is_batch_tracked'] = $this->cBatch;
                if ($this->has('is_active')) $fill['is_active'] = $this->cActive;

                // Harga JUAL dan harga BELI terpisah
                if ($this->has('price_per_m2')) $fill['price_per_m2'] = round((float) ($data['cPrice'] ?? 0), 2);
                if ($this->has('purchase_price')) $fill['purchase_price'] = $buy;

                $mat = new Material();
                $mat->forceFill($fill)->save();

                // Stok awal lewat service: membentuk batch bila dilacak, menjaga I3
                if ($initial > 0) {
                    app(\App\Services\MrpEngine::class)->receiveMaterial($mat, $initial, $initial, $buy, [
                        'sub_type' => 'opening_balance',
                        'reference_type' => 'MaterialSetup',
                        'reference_id' => $mat->id,
                        'idempotency_key' => 'mat-init:' . $mat->id,
                        'notes' => 'Stok awal saat pendaftaran bahan',
                    ]);
                }

                return $mat;
            });
        } catch (\Throwable $e) {
            session()->flash('mat_error', 'Gagal menyimpan bahan: ' . $e->getMessage());
            return;
        }

        $this->closeCreate();
        session()->flash('mat_success', 'Bahan "' . $m->name . '" ditambahkan.' . ($initial > 0 ? ' Stok awal tercatat beserta batch.' : ''));
    }

    /* ================= EDIT ================= */

    public function openEdit($id): void
    {
        if (!$this->guardWrite()) return;

        $m = Material::find($id);
        if (!$m) return;

        $locked = $this->hasMovements((int) $m->id);

        $this->editId = (int) $m->id;
        $this->eName = (string) $m->name;
        $this->eCode = (string) ($m->code ?? '');
        $this->eCategory = (string) $m->category_id;
        $this->eUnit = (string) ($m->unit ?? 'm2');
        $this->ePrice = (string) (float) ($m->price_per_m2 ?? 0);
        $this->eBuy = (string) (float) ($m->purchase_price ?? 0);
        $this->eMin = (string) (float) ($m->minimum_stock ?? 0);
        $this->eMax = (string) (float) ($m->maximum_stock ?? 0);
        $this->eSafety = (string) (float) ($m->safety_stock ?? 0);
        $this->eLead = (string) (int) ($m->lead_time_days ?? 3);
        $this->eShelf = $m->shelf_life_days ? (string) $m->shelf_life_days : '';
        $this->eOrderCost = (string) (float) ($m->ordering_cost ?? 0);
        $this->eHoldRate = (string) (float) ($m->holding_cost_rate ?? 0);
        $this->eMoq = (string) (float) ($m->minimum_order_quantity ?? 0);
        $this->eMultiple = (string) (float) ($m->order_multiple ?? 1);
        $this->eBatch = (bool) ($m->is_batch_tracked ?? false);
        $this->eActive = (bool) ($m->is_active ?? true);
        $this->eUnitLocked = $locked;
        $this->eBatchLocked = $locked;
        $this->detailId = null;
        $this->resetErrorBag();
    }

    public function closeEdit(): void
    {
        $this->editId = null;
        $this->resetErrorBag();
    }

    public function saveEdit(): void
    {
        if (!$this->guardWrite()) return;

        $m = Material::find($this->editId);
        if (!$m) { $this->closeEdit(); return; }

        $data = $this->validate([
            'eName' => ['required', 'string', 'min:2', 'max:150', Rule::unique('materials', 'name')->ignore($m->id)],
            'eCode' => 'nullable|string|max:40',
            'eCategory' => 'required|integer|exists:categories,id',
            'eUnit' => 'required|string|max:20',
            'ePrice' => 'nullable|numeric|min:0|max:100000000',
            'eBuy' => 'nullable|numeric|min:0|max:100000000',
            'eMin' => 'required|numeric|min:0|max:1000000',
            'eMax' => 'nullable|numeric|min:0|max:1000000',
            'eSafety' => 'nullable|numeric|min:0|max:1000000',
            'eLead' => 'required|integer|min:0|max:365',
            'eShelf' => 'nullable|integer|min:1|max:3650',
            'eOrderCost' => 'nullable|numeric|min:0',
            'eHoldRate' => 'nullable|numeric|min:0|max:1',
            'eMoq' => 'nullable|numeric|min:0',
            'eMultiple' => 'nullable|numeric|min:0',
        ], [
            'eName.required' => 'Nama bahan wajib diisi.',
            'eName.unique' => 'Nama bahan sudah dipakai.',
            'eCategory.required' => 'Divisi produksi wajib dipilih.',
            'eMin.required' => 'Batas minimum wajib diisi.',
            'eHoldRate.max' => 'Tarif simpan berupa pecahan 0–1.',
        ]);

        if ((float) ($data['eMax'] ?? 0) > 0 && (float) $data['eMax'] < (float) $data['eMin']) {
            $this->addError('eMax', 'Stok maksimum tidak boleh lebih kecil dari batas minimum.');
            return;
        }

        $locked = $this->hasMovements((int) $m->id);

        // Satuan & mode batch terkunci setelah ada jejak transaksi
        if ($locked && trim($data['eUnit']) !== (string) $m->unit) {
            $this->addError('eUnit', 'Satuan terkunci: bahan ini sudah memiliki jejak transaksi.');
            return;
        }
        if ($locked && $this->eBatch !== (bool) $m->is_batch_tracked) {
            $this->addError('eBatch', 'Mode pelacakan batch terkunci setelah ada jejak transaksi.');
            return;
        }

        $fill = [
            'name' => trim($data['eName']),
            'category_id' => (int) $data['eCategory'],
            'minimum_stock' => round((float) $data['eMin'], 4),
        ];
        if ($this->has('slug')) $fill['slug'] = $this->slugFor($fill['name'], $m->id);
        if ($this->has('code')) $fill['code'] = trim((string) ($data['eCode'] ?? '')) ?: null;
        if (!$locked && $this->has('unit')) $fill['unit'] = trim($data['eUnit']);
        if (!$locked && $this->has('is_batch_tracked')) $fill['is_batch_tracked'] = $this->eBatch;
        if ($this->has('maximum_stock')) $fill['maximum_stock'] = round((float) ($data['eMax'] ?? 0), 4);
        if ($this->has('safety_stock')) $fill['safety_stock'] = round((float) ($data['eSafety'] ?? 0), 4);
        if ($this->has('lead_time_days')) $fill['lead_time_days'] = (int) $data['eLead'];
        if ($this->has('shelf_life_days')) $fill['shelf_life_days'] = ($data['eShelf'] ?? '') !== '' ? (int) $data['eShelf'] : null;
        if ($this->has('ordering_cost')) $fill['ordering_cost'] = round((float) ($data['eOrderCost'] ?? 0), 2);
        if ($this->has('holding_cost_rate')) $fill['holding_cost_rate'] = round((float) ($data['eHoldRate'] ?? 0), 2);
        if ($this->has('minimum_order_quantity')) $fill['minimum_order_quantity'] = round((float) ($data['eMoq'] ?? 0), 4);
        if ($this->has('order_multiple')) $fill['order_multiple'] = round((float) ($data['eMultiple'] ?? 1), 4) ?: 1;
        if ($this->has('price_per_m2')) $fill['price_per_m2'] = round((float) ($data['ePrice'] ?? 0), 2);
        if ($this->has('purchase_price')) $fill['purchase_price'] = round((float) ($data['eBuy'] ?? 0), 2);

        // is_active diurus lewat toggleActive agar wajib alasan
        $m->forceFill($fill)->save();

        $this->closeEdit();
        session()->flash('mat_success', 'Bahan "' . $m->name . '" diperbarui. Jumlah stok hanya berubah lewat penerimaan, produksi, atau opname.');
    }

    /** Nonaktif wajib alasan (PR-05); aktif kembali tidak perlu. */
    public function toggleActive($id, ?string $reason = null): void
    {
        if (!$this->guardWrite()) return;
        if (!$this->has('is_active')) return;

        $m = Material::find($id);
        if (!$m) return;

        $turningOff = (bool) $m->is_active;
        $reason = trim((string) $reason);

        if ($turningOff && $reason === '') {
            $this->deleteId = (int) $m->id;
            session()->flash('mat_error', 'Isi alasan penonaktifan bahan.');
            return;
        }

        $m->forceFill(['is_active' => !$turningOff])->save();

        if ($turningOff) {
            DecisionOverride::record(
                'material', 'Material', $m->id, 'MATERIAL_DEACTIVATED',
                'Bahan dinonaktifkan dari master.', $reason,
                ['stock' => $m->stock, 'reserved' => $m->stock_reserved]
            );
        }

        $this->deactivateReason = '';
        $this->deleteId = null;

        session()->flash('mat_success', 'Bahan "' . $m->name . '" sekarang ' . ($m->is_active ? 'aktif' : 'nonaktif') . '. Stok dan riwayat tetap utuh.');
    }

    /* ================= NONAKTIF (bukan hapus) ================= */

    public function openDelete($id): void
    {
        if (!$this->guardWrite()) return;
        $m = Material::find($id);
        if (!$m) return;
        $this->deleteId = (int) $m->id;
        $this->deactivateReason = '';
        $this->detailId = null;
    }

    public function closeDelete(): void
    {
        $this->deleteId = null;
        $this->deactivateReason = '';
    }

    /** UC-04: tidak ada hapus fisik bahan. Hanya penonaktifan beralasan. */
    public function confirmDelete(): void
    {
        if (!$this->guardWrite()) return;

        $m = Material::find($this->deleteId);
        if (!$m) { $this->closeDelete(); return; }

        $reason = trim($this->deactivateReason);
        if ($reason === '') {
            session()->flash('mat_error', 'Bahan tidak dapat dihapus. Isi alasan untuk MENONAKTIFKAN.');
            return;
        }

        $m->forceFill(['is_active' => false])->save();

        DecisionOverride::record(
            'material', 'Material', $m->id, 'MATERIAL_DEACTIVATED',
            'Bahan dinonaktifkan dari master.', $reason,
            ['stock' => $m->stock, 'reserved' => $m->stock_reserved]
        );

        $name = $m->name;
        $this->closeDelete();
        session()->flash('mat_success', 'Bahan "' . $name . '" dinonaktifkan. Riwayat, stok, dan resep tetap utuh.');
    }

    public function deactivateInstead(): void
    {
        $this->confirmDelete();
    }

    private function refCount(int $id): int
    {
        $refs = OrderItem::where('material_id', $id)->count();
        $refs += DB::table('material_movements')->where('material_id', $id)->count();
        if (Schema::hasTable('service_bom_items')) $refs += DB::table('service_bom_items')->where('material_id', $id)->count();
        return $refs;
    }

    /* ================= DETAIL & FILTER ================= */

    public function openDetail($id): void { $this->detailId = (int) $id; }
    public function closeDetail(): void { $this->detailId = null; }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = 'all';
        $this->statusFilter = 'all';
        $this->sort = 'urgency';
    }

        private function buildRows(): array
    {
        $cats = Category::pluck('name', 'id')->all();
        $materials = Material::orderBy('name')->get();

        $today    = now()->toDateString();
        $days     = max(1, \App\Models\SystemParameter::int('usage_observation_days', 30));
        $since    = now()->subDays($days)->startOfDay();
        $warnDays = \App\Models\SystemParameter::int('expiry_warning_days', 30);

        // (1) B = sisa batch kedaluwarsa; nilai batch = SUM(remaining x unit_cost)
        $blocked = []; $batchValue = [];
        foreach (DB::table('material_batches')
            ->selectRaw("material_id,
                COALESCE(SUM(CASE WHEN status = 'expired' OR (expiry_date IS NOT NULL AND expiry_date < ?) THEN remaining_quantity ELSE 0 END), 0) as b,
                COALESCE(SUM(remaining_quantity * unit_cost), 0) as v", [$today])
            ->groupBy('material_id')->get() as $r) {
            $blocked[(int) $r->material_id]    = (float) $r->b;
            $batchValue[(int) $r->material_id] = (float) $r->v;
        }

        // (2) Batch mendekati kedaluwarsa (belum lewat tanggal)
        $expiring = [];
        foreach (DB::table('material_batches')
            ->where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', now()->addDays($warnDays)->toDateString())
            ->selectRaw('material_id, COUNT(*) as c, COALESCE(SUM(remaining_quantity),0) as q')
            ->groupBy('material_id')->get() as $r) {
            $expiring[(int) $r->material_id] = ['count' => (int) $r->c, 'qty' => (float) $r->q];
        }

        // (3) d_rata HANYA dari 4 sub-tipe pemakaian sah
        $usage = [];
        foreach (DB::table('material_movements')
            ->where('movement_type', 'out')
            ->whereIn('sub_type', Material::USAGE_SUBTYPES)
            ->where('movement_date', '>=', $since)
            ->selectRaw('material_id, COALESCE(SUM(quantity),0) as q')
            ->groupBy('material_id')->get() as $r) {
            $usage[(int) $r->material_id] = (float) $r->q;
        }

        // (4) Kekurangan agregat
        $shortage = [];
        foreach (DB::table('batch_material_requirements')
            ->selectRaw('material_id, COALESCE(SUM(shortage_quantity),0) as s')
            ->groupBy('material_id')->get() as $r) {
            $shortage[(int) $r->material_id] = (float) $r->s;
        }

        // (5) Kedatangan terjadwal: approved & partially_received
        $scheduled = [];
        foreach (DB::table('purchase_requests')
            ->whereIn('status', ['approved', 'partially_received'])
            ->selectRaw('material_id, COALESCE(SUM(GREATEST(0, COALESCE(approved_quantity, requested_quantity) - COALESCE(received_quantity,0))),0) as s')
            ->groupBy('material_id')->get() as $r) {
            $scheduled[(int) $r->material_id] = (float) $r->s;
        }

        // (6) Referensi & penanda satuan terkunci
        $refOi = OrderItem::selectRaw('material_id, COUNT(*) as c')->groupBy('material_id')->pluck('c', 'material_id');
        $refMv = DB::table('material_movements')->selectRaw('material_id, COUNT(*) as c')->groupBy('material_id')->pluck('c', 'material_id');
        $refBi = Schema::hasTable('service_bom_items')
            ? DB::table('service_bom_items')->selectRaw('material_id, COUNT(*) as c')->groupBy('material_id')->pluck('c', 'material_id')
            : collect();

        $out = [];

        foreach ($materials as $m) {
            $id = (int) $m->id;

            // S, B, U, R, N — rumus identik dengan model
            $s = D::of($m->stock);
            $b = $m->is_batch_tracked ? D::of($blocked[$id] ?? 0) : D::of(0);
            $u = D::max(0, D::sub($s, $b));
            $r = D::of($m->stock_reserved);
            $n = D::sub($u, $r);

            $used = (float) ($usage[$id] ?? 0);
            $avg  = D::div($used, $days);
            $lead = (int) ($m->lead_time_days ?? 0);
            $ss   = D::of($m->safety_stock);
            $min  = D::of($m->minimum_stock);
            $max  = D::of($m->maximum_stock);
            $rop  = D::max(D::add(D::mul($avg, $lead), $ss), $min);

            // Status empat warna, berurutan & saling lepas
            $modelStatus = D::cmp($n, $ss) <= 0 ? 'mendesak'
                : (D::cmp($n, $rop) <= 0 ? 'peringatan'
                : (D::isPos($max) && D::cmp($n, $max) > 0 ? 'berlebih' : 'aman'));

            $cause = null;
            if ($modelStatus === 'mendesak') {
                $cause = D::cmp($s, 0) <= 0 ? 'habis_fisik'
                    : (D::cmp($u, 0) <= 0 ? 'habis_layak'
                    : (D::cmp($n, 0) <= 0 ? 'habis_alokasi' : 'cadangan_terpakai'));
            }

            $short = D::of($shortage[$id] ?? 0);
            $urgency = (D::isPos($short) || D::isZero($n)) ? 'critical'
                : (in_array($modelStatus, ['mendesak', 'peringatan'], true) ? 'warning' : 'normal');

            $status = match ($modelStatus) {
                'mendesak'   => D::cmp($n, 0) <= 0 ? 'habis' : 'kritis',
                'peringatan' => 'reorder',
                'berlebih'   => 'over',
                default      => 'aman',
            };

            // Saran: kekurangan agregat netto, else ROP* - N; lalu MOQ & kelipatan
            $sched       = D::of($scheduled[$id] ?? 0);
            $netShortage = D::max(0, D::sub(D::sub($short, $n), $sched));
            $base        = D::isPos($netShortage) ? $netShortage : D::max(0, D::sub($rop, $n));
            $suggest     = D::isPos($base) ? $m->applyLotSizing($base) : D::of(0);
            if (strtolower((string) $m->unit) === 'pcs') $suggest = D::ceilToInt($suggest);

            $buy   = (float) ($m->purchase_price ?? 0);
            $sell  = (float) ($m->price_per_m2 ?? 0);
            $value = $m->is_batch_tracked ? ($batchValue[$id] ?? 0.0) : round((float) $m->stock * $buy, 2);

            $nFloat   = (float) $n;
            $ropFloat = (float) $rop;
            $avgFloat = (float) $avg;

            $mvCount = (int) ($refMv[$id] ?? 0);

            $out[] = [
                'id' => $id,
                'name' => (string) $m->name,
                'code' => (string) ($m->code ?? ''),
                'category' => (string) ($cats[$m->category_id] ?? 'Tanpa divisi'),
                'category_id' => (int) $m->category_id,
                'unit' => $this->unitLabel((string) ($m->unit ?? 'm2')),
                'price' => $buy,
                'sell_price' => $sell,
                'no_price' => $buy <= 0,
                'stock' => (float) $m->stock,
                'reserved' => (float) $r,
                'blocked' => (float) $b,
                'usable' => (float) $u,
                'net' => $nFloat,
                'min' => (float) $min,
                'max' => (float) $max,
                'safety' => (float) $ss,
                'rop' => $ropFloat,
                'no_rop' => D::cmp($min, 0) <= 0,
                'value' => round($value, 2),
                'net_value' => round(max(0, $nFloat) * $buy, 2),
                'status' => $status,
                'status_label' => $modelStatus,
                'urgency' => $urgency,
                'shortage_cause' => $cause,
                'coverage' => $ropFloat > 0 ? max(0, min(100, (int) round(max(0, $nFloat) / $ropFloat * 100))) : null,
                'lead' => max(0, $lead),
                'avg' => $avgFloat,
                'used30' => round($used, 2),
                'cover' => $avgFloat > 0 ? (int) floor(max(0, $nFloat) / $avgFloat) : null,
                'suggest' => (float) $suggest,
                'suggest_cost' => round((float) $suggest * $buy, 2),
                'moq' => (float) ($m->minimum_order_quantity ?? 0),
                'multiple' => (float) ($m->order_multiple ?? 1),
                'active' => (bool) ($m->is_active ?? true),
                'batch' => (bool) ($m->is_batch_tracked ?? false),
                'shelf' => $m->shelf_life_days ? (int) $m->shelf_life_days : null,
                'expiring' => $expiring[$id] ?? null,
                'refs' => (int) ($refOi[$id] ?? 0) + $mvCount + (int) ($refBi[$id] ?? 0),
                'locked' => $mvCount > 0,
                'created' => $m->created_at?->format('d M Y'),
            ];
        }

        return $out;
    }

    private function filterRows(array $rows): array
    {
        $term = mb_strtolower(trim($this->search));

        $out = array_values(array_filter($rows, function ($r) use ($term) {
            if ($this->categoryFilter !== 'all' && (string) $r['category_id'] !== (string) $this->categoryFilter) return false;
            if ($this->statusFilter === 'critical' && !in_array($r['status'], ['habis', 'kritis'], true)) return false;
            if ($this->statusFilter === 'reorder' && $r['status'] !== 'reorder') return false;
            if ($this->statusFilter === 'safe' && !in_array($r['status'], ['aman', 'over'], true)) return false;
            if ($this->statusFilter === 'norop' && !$r['no_rop']) return false;
            if ($this->statusFilter === 'noprice' && !$r['no_price']) return false;
            if ($this->statusFilter === 'inactive' && $r['active']) return false;
            if ($term === '') return true;
            return str_contains(mb_strtolower($r['name']), $term) || str_contains(mb_strtolower($r['category']), $term);
        }));

        usort($out, function ($a, $b) {
            if ($this->sort === 'name') return strcmp($a['name'], $b['name']);
            if ($this->sort === 'value') return $b['value'] <=> $a['value'];
            if ($this->sort === 'stock') return $a['net'] <=> $b['net'];
            if ($this->sort === 'cover') return [$a['cover'] ?? 99999, $a['name']] <=> [$b['cover'] ?? 99999, $b['name']];
            if ($this->sort === 'category') return [$a['category'], $a['name']] <=> [$b['category'], $b['name']];
            $rank = ['habis' => 0, 'kritis' => 1, 'reorder' => 2, 'over' => 3, 'aman' => 4];
            return [$rank[$a['status']] ?? 9, $a['coverage'] ?? 999, $a['name']] <=> [$rank[$b['status']] ?? 9, $b['coverage'] ?? 999, $b['name']];
        });

        return $out;
    }

    /* ================= EKSPOR ================= */

    private function exportHead(): array
    {
        return ['Nama Bahan', 'Kode', 'Divisi', 'Satuan', 'Harga Beli', 'Harga Jual', 'Stok Fisik', 'Terblokir', 'Teralokasi', 'Layak Pakai', 'Bebas (N)', 'Batas Minimum', 'ROP*', 'Stok Maksimum', 'Cakupan %', 'Rata-rata /Hari', 'Cukup Untuk (hari)', 'Lead Time', 'Nilai Stok', 'Status', 'Urgensi', 'Saran Beli', 'Estimasi Biaya', 'Aktif'];
    }

    private function exportLine(array $r): array
    {
        return [
            $r['name'], $r['code'], $r['category'], $r['unit'], $r['price'], $r['sell_price'],
            $r['stock'], $r['blocked'], $r['reserved'], $r['usable'], $r['net'],
            $r['min'], $r['rop'], $r['max'], $r['coverage'] ?? '-', $r['avg'], $r['cover'] ?? '-', $r['lead'],
            $r['value'], $r['status_label'], $r['urgency'], $r['suggest'], $r['suggest_cost'],
            $r['active'] ? 'Aktif' : 'Nonaktif',
        ];
    }

    public function exportExcel()
    {
        $rows = $this->filterRows($this->buildRows());

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";
        $xml .= '<Styles><Style ss:ID="h"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#0A3F33" ss:Pattern="Solid"/></Style>'
              . '<Style ss:ID="n"><NumberFormat ss:Format="#,##0.00"/></Style></Styles>' . "\n";
        $xml .= '<Worksheet ss:Name="Bahan Baku"><Table>' . "\n";
        $xml .= '<Row>';
        foreach ($this->exportHead() as $h) $xml .= '<Cell ss:StyleID="h"><Data ss:Type="String">' . htmlspecialchars($h, ENT_XML1) . '</Data></Cell>';
        $xml .= '</Row>' . "\n";

        foreach ($rows as $r) {
            $xml .= '<Row>';
            foreach ($this->exportLine($r) as $v) {
                $isNum = is_int($v) || is_float($v);
                $xml .= '<Cell' . ($isNum ? ' ss:StyleID="n"' : '') . '><Data ss:Type="' . ($isNum ? 'Number' : 'String') . '">'
                      . htmlspecialchars((string) $v, ENT_XML1) . '</Data></Cell>';
            }
            $xml .= '</Row>' . "\n";
        }
        $xml .= '</Table></Worksheet></Workbook>';

        return response()->streamDownload(function () use ($xml) { echo $xml; }, 'bahan-baku-' . now()->format('Ymd-His') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function exportCsv()
    {
        $rows = $this->filterRows($this->buildRows());
        $head = $this->exportHead();

        return response()->streamDownload(function () use ($rows, $head) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head, ';');
            foreach ($rows as $r) fputcsv($out, $this->exportLine($r), ';');
            fclose($out);
        }, 'bahan-baku-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        $all = $this->buildRows();
        $rows = $this->filterRows($all);

        $value = 0.0; $netValue = 0.0; $critical = 0; $reorder = 0; $safe = 0; $noRop = 0; $noPrice = 0; $restock = 0.0;
        foreach ($all as $r) {
            if (!$r['active']) continue;
            $value += $r['value'];
            $netValue += $r['net_value'];
            if (in_array($r['status'], ['habis', 'kritis'], true)) { $critical++; $restock += $r['suggest_cost']; }
            if ($r['status'] === 'reorder') $reorder++;
            if (in_array($r['status'], ['aman', 'over'], true)) $safe++;
            if ($r['no_rop']) $noRop++;
            if ($r['no_price']) $noPrice++;
        }

        $detail = null;
        if ($this->detailId) {
            $detail = collect($all)->firstWhere('id', $this->detailId);
            if ($detail) {
                $detail['movements'] = DB::table('material_movements')
                    ->where('material_id', $this->detailId)
                    ->orderByDesc('id')->limit(8)->get()
                    ->map(function ($x) {
                        $type = strtolower((string) ($x->movement_type ?? ''));
                        $sub = (string) ($x->sub_type ?? '');
                        $q = (float) ($x->quantity ?? 0);
                        $sign = match ($type) {
                            'in' => 1,
                            'out' => -1,
                            'adjustment' => in_array($sub, ['decrease', 'write_off'], true) ? -1 : 1,
                            default => 0,   // reserve/release tidak mengubah fisik
                        };
                        return [
                            'date' => !empty($x->movement_date) ? Carbon::parse($x->movement_date)->format('d M Y') : '—',
                            'type' => $type,
                            'sub' => $sub !== '' ? $sub : '—',
                            'qty' => $sign === 0 ? 0.0 : ($sign < 0 ? -abs($q) : abs($q)),
                            'value' => (float) ($x->total_cost ?? 0),
                            'note' => (string) ($x->notes ?? ''),
                        ];
                    })->all();

                $detail['batches'] = [];
                if ($this->hasBatchTable) {
                    $detail['batches'] = DB::table('material_batches')
                        ->where('material_id', $this->detailId)
                        ->where('remaining_quantity', '>', 0)
                        ->orderByRaw('expiry_date IS NULL, expiry_date ASC')
                        ->orderBy('received_date')->limit(6)->get()
                        ->map(fn($x) => [
                            'number' => (string) $x->batch_number,
                            'qty' => (float) $x->remaining_quantity,
                            'cost' => (float) $x->unit_cost,
                            'status' => (string) $x->status,
                            'received' => $x->received_date ? Carbon::parse($x->received_date)->format('d M Y') : '—',
                            'expiry' => $x->expiry_date ? Carbon::parse($x->expiry_date)->format('d M Y') : null,
                            'days' => $x->expiry_date ? (int) now()->startOfDay()->diffInDays(Carbon::parse($x->expiry_date)->startOfDay(), false) : null,
                        ])->all();
                }
            }
        }

        $deleteTarget = $this->deleteId ? collect($all)->firstWhere('id', $this->deleteId) : null;

        $opnameRoute = null;
        foreach (['admin.stock-opname', 'admin.opname', 'admin.stock.opname', 'admin.stock_opname'] as $r) {
            if (Route::has($r)) { $opnameRoute = $r; break; }
        }

        return view('livewire.admin.materials', [
            'rows' => $rows,
            'detail' => $detail,
            'deleteTarget' => $deleteTarget,
            'opnameRoute' => $opnameRoute,
            'canWrite' => $this->canWrite(),
            'categories' => Category::orderBy('name')->get(['id', 'name'])->map(fn($c) => ['id' => $c->id, 'name' => (string) $c->name])->all(),
            'stats' => [
                'total' => count($all),
                'shown' => count($rows),
                'value' => round($value, 2),
                'net_value' => round($netValue, 2),
                'critical' => $critical,
                'reorder' => $reorder,
                'safe' => $safe,
                'no_rop' => $noRop,
                'no_price' => $noPrice,
                'restock' => round($restock, 2),
            ],
            'hasActive' => $this->has('is_active'),
            'hasMax' => $this->has('maximum_stock'),
            'hasLead' => $this->has('lead_time_days'),
            'hasBatch' => $this->has('is_batch_tracked'),
            'hasShelf' => $this->has('shelf_life_days'),
            'hasFilter' => $this->search !== '' || $this->categoryFilter !== 'all' || $this->statusFilter !== 'all',
        ]);
    }
}