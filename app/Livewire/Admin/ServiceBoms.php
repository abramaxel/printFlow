<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Service;
use App\Models\Material;
use App\Models\Category;
use App\Models\ServiceBomItem;
use App\Models\DecisionOverride;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Layout('components.layouts.admin')]
#[Title('Kelola BOM Layanan')]
class ServiceBoms extends Component
{
    public string $search = '';
    public string $categoryFilter = 'all';
    public bool $onlyMissing = false;
    public string $sort = 'name';

    public ?int $serviceId = null;
    public array $items = [];
    public string $bomNotes = '';
    public bool $bomActive = true;
    public int $bomVersion = 0;
    public bool $bomExists = false;

    /** UC-06: versi aktif terkunci; perubahan melahirkan versi baru. */
    public ?int $bomId = null;
    public bool $bomLocked = false;
    public bool $revisionMode = false;
    public array $versions = [];
    public string $deactivateReason = '';

    public string $simArea = '1';
    public string $simQty = '1';

    public string $materialQuery = '';
    public array $materialMatches = [];

    public bool $showCopy = false;
    public string $copyQuery = '';
    public ?int $copyTargetId = null;

    public array $schema = ['ready' => false];

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'produksi', 'production'], true)) {
            abort(403, 'Kelola BOM hanya untuk tim produksi/gudang dan owner.');
        }

        $this->resolveSchema();

        if ($sid = (int) request('service', 0)) {
            $this->selectService($sid);
        }
    }

    private function pick(array $cols, array $candidates): ?string
    {
        foreach ($candidates as $c) {
            if (in_array($c, $cols, true)) return $c;
        }
        return null;
    }

    private function resolveSchema(): void
    {
        if (!Schema::hasTable('service_boms') || !Schema::hasTable('service_bom_items')) {
            $this->schema = ['ready' => false];
            return;
        }

        $b = Schema::getColumnListing('service_boms');
        $i = Schema::getColumnListing('service_bom_items');

        $qty = $this->pick($i, ['quantity_per_unit', 'quantity_per_m2', 'quantity', 'usage_per_unit', 'qty_per_unit']);
        $fk  = $this->pick($i, ['service_bom_id', 'bom_id']);

        if (!$qty || !$fk || !in_array('service_id', $b, true)) {
            $this->schema = ['ready' => false];
            return;
        }

        $this->schema = [
            'ready'    => true,
            'fk'       => $fk,
            'qty'      => $qty,
            'scrap'    => $this->pick($i, ['scrap_percentage', 'scrap_allowance', 'scrap_percent', 'waste_percentage']),
            'unit'     => $this->pick($i, ['unit']),
            'basis'    => $this->pick($i, ['basis_type']),
            'notes'    => $this->pick($i, ['notes', 'note', 'description']),
            'order'    => $this->pick($i, ['sort_order', 'position', 'order']),
            'optional' => $this->pick($i, ['is_optional', 'optional']),
            'b_active' => $this->pick($b, ['is_active', 'active']),
            'b_notes'  => $this->pick($b, ['notes', 'note', 'description']),
            'b_ver'    => $this->pick($b, ['version']),
            'b_name'   => $this->pick($b, ['name']),
            'b_code'   => $this->pick($b, ['code']),
            'b_scrap'  => $this->pick($b, ['scrap_percentage', 'scrap_allowance']),
            'b_dim'    => $this->pick($b, ['dimension_required']),
        ];
    }

    /** Harga BELI untuk simulasi biaya; N = U - R untuk ketersediaan. */
    private function materials(): array
    {
        $out = [];
        foreach (Material::orderBy('name')->get() as $m) {
            $out[$m->id] = [
                'id'     => $m->id,
                'name'   => (string) $m->name,
                'unit'   => (string) ($m->unit ?? 'm²'),
                'price'  => (float) ($m->purchase_price ?: $m->price_per_m2 ?: 0),
                'net'    => (float) $m->n,
                'min'    => (float) ($m->minimum_stock ?? 0),
                'active' => (bool) ($m->is_active ?? true),
            ];
        }
        return $out;
    }

    public function selectService($id): void
    {
        $service = Service::find($id);
        if (!$service) return;

        $this->serviceId = (int) $service->id;
        $this->items = [];
        $this->bomNotes = '';
        $this->bomActive = true;
        $this->bomVersion = 0;
        $this->bomExists = false;
        $this->bomId = null;
        $this->bomLocked = false;
        $this->revisionMode = false;
        $this->versions = [];
        $this->deactivateReason = '';
        $this->materialQuery = '';
        $this->materialMatches = [];
        $this->showCopy = false;
        $this->copyTargetId = null;
        $this->copyQuery = '';
        $this->resetErrorBag();

        if (!($this->schema['ready'] ?? false)) return;

        $all = DB::table('service_boms')->where('service_id', $service->id)
            ->orderByDesc('version')->orderByDesc('id')->get();

        foreach ($all as $v) {
            $this->versions[] = [
                'id' => (int) $v->id,
                'version' => (int) ($v->version ?? 1),
                'active' => $this->schema['b_active'] ? (bool) ($v->{$this->schema['b_active']} ?? false) : false,
                'items' => (int) DB::table('service_bom_items')->where($this->schema['fk'], $v->id)->count(),
                'created' => $v->created_at ? \Carbon\Carbon::parse($v->created_at)->format('d M Y, H:i') : null,
            ];
        }

        // Pilih versi AKTIF; bila tidak ada, versi terbaru
        $bom = $all->firstWhere($this->schema['b_active'] ?? 'is_active', true) ?: $all->first();

        if (!$bom) {
            $this->addItem();
            return;
        }

        $this->bomExists = true;
        $this->bomId = (int) $bom->id;
        $this->bomVersion = (int) ($bom->version ?? 1);
        $this->bomActive = $this->schema['b_active'] ? (bool) ($bom->{$this->schema['b_active']} ?? true) : true;
        $this->bomLocked = $this->bomActive;   // versi aktif TIDAK boleh disunting
        if ($this->schema['b_notes']) $this->bomNotes = (string) ($bom->{$this->schema['b_notes']} ?? '');

        $orderCol = $this->schema['order'] ?: 'id';
        $rows = DB::table('service_bom_items')->where($this->schema['fk'], $bom->id)->orderBy($orderCol)->orderBy('id')->get();

        $catalog = $this->materials();
        foreach ($rows as $r) {
            $mid = (int) $r->material_id;
            $unit = (string) ($this->schema['unit'] ? ($r->{$this->schema['unit']} ?? '') : '') ?: ($catalog[$mid]['unit'] ?? 'm²');
            $this->items[] = [
                'material_id' => $mid,
                'qty'         => (float) ($r->{$this->schema['qty']} ?? 1),
                'scrap'       => (float) ($this->schema['scrap'] ? ($r->{$this->schema['scrap']} ?? 0) : 0),
                'unit'        => $unit,
                'basis'       => (string) ($this->schema['basis'] ? ($r->{$this->schema['basis']} ?? 'area') : 'area'),
                'optional'    => (bool) ($this->schema['optional'] ? ($r->{$this->schema['optional']} ?? false) : false),
                'notes'       => (string) ($this->schema['notes'] ? ($r->{$this->schema['notes']} ?? '') : ''),
            ];
        }

        if (empty($this->items)) $this->addItem();
        $this->dispatch('bom-scroll-to-editor');
    }

    /** UC-06: mulai revisi -> versi BARU, resep lama tetap tersimpan. */
    public function startRevision(): void
    {
        if (!$this->serviceId) return;

        $max = (int) DB::table('service_boms')->where('service_id', $this->serviceId)->max('version');
        $this->bomVersion = $max + 1;
        $this->bomLocked = false;
        $this->revisionMode = true;
        $this->bomActive = true;

        session()->flash('bom_success', 'Mode revisi aktif. Perubahan akan disimpan sebagai versi ' . $this->bomVersion . '; versi lama tetap tersimpan.');
    }

    public function addItem(): void
    {
        $this->items[] = ['material_id' => '', 'qty' => 1, 'scrap' => 0, 'unit' => 'm²', 'basis' => 'area', 'optional' => false, 'notes' => ''];
    }

    public function removeItem($index): void
    {
        if ($this->bomLocked) { session()->flash('bom_error', 'Versi aktif terkunci. Tekan "Revisi" untuk membuat versi baru.'); return; }
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function moveItem($index, $direction): void
    {
        if ($this->bomLocked) return;
        $to = $direction === 'up' ? $index - 1 : $index + 1;
        if (!isset($this->items[$index]) || !isset($this->items[$to])) return;
        $tmp = $this->items[$index];
        $this->items[$index] = $this->items[$to];
        $this->items[$to] = $tmp;
    }

    public function updatedItems($value, $key): void
    {
        $key = (string) $key;
        $idx = (int) (explode('.', $key)[1] ?? 0);
        if (!isset($this->items[$idx])) return;

        if (str_ends_with($key, '.material_id')) {
            $m = Material::find($this->items[$idx]['material_id'] ?? null);
            if ($m) {
                $unit = (string) ($m->unit ?? 'm²');
                $this->items[$idx]['unit'] = $unit;
                // pcs = komponen per unit; m2/liter = komponen per luas
                $this->items[$idx]['basis'] = strtolower($unit) === 'pcs' ? 'unit' : 'area';
            }
        }
    }

    public function updatedMaterialQuery($value): void
    {
        $this->materialMatches = [];
        $q = trim((string) $value);
        if (mb_strlen($q) < 2) return;

        $like = '%' . mb_strtolower($q) . '%';
        $used = array_filter(array_column($this->items, 'material_id'));

        $this->materialMatches = Material::whereRaw('LOWER(name) LIKE ?', [$like])
            ->whereNotIn('id', $used ?: [0])
            ->orderBy('name')->limit(6)->get()
            ->map(fn($m) => [
                'id' => $m->id, 'name' => (string) $m->name, 'unit' => (string) ($m->unit ?? 'm²'),
                'price' => (float) ($m->purchase_price ?: $m->price_per_m2 ?: 0),
                'net' => (float) $m->n,
                'active' => (bool) ($m->is_active ?? true),
            ])->all();
    }

    public function attachMaterial($id): void
    {
        if ($this->bomLocked) { session()->flash('bom_error', 'Versi aktif terkunci. Tekan "Revisi" dulu.'); return; }

        $m = Material::find($id);
        if (!$m) return;

        foreach ($this->items as $it) {
            if ((int) $it['material_id'] === (int) $id) {
                session()->flash('bom_warning', 'Bahan ' . $m->name . ' sudah ada di resep.');
                return;
            }
        }

        $blank = null;
        foreach ($this->items as $i => $it) {
            if (empty($it['material_id'])) { $blank = $i; break; }
        }

        $unit = (string) ($m->unit ?? 'm²');
        $row = [
            'material_id' => (int) $m->id,
            'qty' => 1, 'scrap' => 0,
            'unit' => $unit,
            'basis' => strtolower($unit) === 'pcs' ? 'unit' : 'area',
            'optional' => false, 'notes' => '',
        ];

        if ($blank !== null) $this->items[$blank] = $row;
        else $this->items[] = $row;

        $this->materialQuery = '';
        $this->materialMatches = [];
    }

    public function save(): void
    {
        if (!$this->serviceId) { $this->addError('service', 'Pilih layanan terlebih dahulu.'); return; }
        if (!($this->schema['ready'] ?? false)) {
            session()->flash('bom_error', 'Skema BOM belum siap. Jalankan php artisan migrate.');
            return;
        }
        if ($this->bomLocked) {
            session()->flash('bom_error', 'Versi aktif tidak boleh disunting. Tekan "Revisi" untuk membuat versi baru.');
            return;
        }

        $clean = [];
        foreach ($this->items as $it) {
            if (empty($it['material_id'])) continue;
            $clean[] = $it;
        }
        if (empty($clean)) { $this->addError('items', 'Resep harus punya minimal satu bahan.'); return; }

        $this->items = array_values($clean);

        $this->validate([
            'items.*.material_id' => 'required|integer|exists:materials,id',
            'items.*.qty'         => 'required|numeric|min:0.0001|max:100000',
            'items.*.scrap'       => 'nullable|numeric|min:0|max:100',
            'items.*.basis'       => 'required|in:area,unit',
            'items.*.notes'       => 'nullable|string|max:255',
            'bomNotes'            => 'nullable|string|max:500',
        ], [
            'items.*.material_id.required' => 'Setiap baris wajib memilih bahan.',
            'items.*.qty.required'         => 'Kebutuhan per satuan wajib diisi.',
            'items.*.qty.min'              => 'Kebutuhan harus lebih dari 0.',
            'items.*.scrap.max'            => 'Scrap maksimal 100%.',
            'items.*.basis.in'             => 'Basis komponen harus area atau unit.',
        ]);

        $seen = [];
        foreach ($this->items as $i => $it) {
            $mid = (int) $it['material_id'];
            if (isset($seen[$mid])) {
                $this->addError('items.' . $i . '.material_id', 'Bahan ini sudah dipakai di baris lain.');
                return;
            }
            $seen[$mid] = true;
        }

        $service = Service::find($this->serviceId);
        if (!$service) return;

        try {
            $newId = DB::transaction(function () use ($service) {
                // UC-06: satu versi aktif per layanan -> nonaktifkan dulu
                if ($this->schema['b_active']) {
                    DB::table('service_boms')->where('service_id', $service->id)
                        ->update([$this->schema['b_active'] => false, 'updated_at' => now()]);
                }

                $version = ((int) DB::table('service_boms')->where('service_id', $service->id)->max('version')) + 1;

                $data = ['service_id' => $service->id, 'created_at' => now(), 'updated_at' => now()];
                if ($this->schema['b_name'])   $data[$this->schema['b_name']] = 'Resep ' . $service->name;
                if ($this->schema['b_code'])   $data[$this->schema['b_code']] = 'BOM-' . $service->id . '-v' . $version;
                if ($this->schema['b_active']) $data[$this->schema['b_active']] = true;
                if ($this->schema['b_notes'])  $data[$this->schema['b_notes']] = trim($this->bomNotes) ?: null;
                if ($this->schema['b_ver'])    $data[$this->schema['b_ver']] = $version;

                // BARIS BARU — versi lama tidak disentuh
                $bomId = DB::table('service_boms')->insertGetId($data);

                $itemCols = Schema::getColumnListing('service_bom_items');
                foreach ($this->items as $i => $it) {
                    $row = [
                        $this->schema['fk'] => $bomId,
                        'material_id' => (int) $it['material_id'],
                        $this->schema['qty'] => round((float) $it['qty'], 4),
                    ];
                    if ($this->schema['scrap'])    $row[$this->schema['scrap']] = round((float) ($it['scrap'] ?? 0), 2);
                    if ($this->schema['unit'])     $row[$this->schema['unit']] = (string) ($it['unit'] ?: 'm2');
                    if ($this->schema['basis'])    $row[$this->schema['basis']] = (string) ($it['basis'] ?: 'area');
                    if ($this->schema['optional']) $row[$this->schema['optional']] = (bool) ($it['optional'] ?? false);
                    if ($this->schema['order'])    $row[$this->schema['order']] = $i;
                    if ($this->schema['notes'])    $row[$this->schema['notes']] = trim((string) ($it['notes'] ?? '')) ?: null;
                    if (in_array('created_at', $itemCols, true)) { $row['created_at'] = now(); $row['updated_at'] = now(); }
                    DB::table('service_bom_items')->insert($row);
                }

                return $bomId;
            });

            $this->bomId = (int) $newId;
            $this->bomExists = true;
            $this->bomLocked = true;
            $this->revisionMode = false;
            $this->selectService($this->serviceId);
            session()->flash('bom_success', 'Resep ' . $service->name . ' disimpan sebagai versi ' . $this->bomVersion . ' (' . count($this->items) . ' bahan). Versi lama tetap tersimpan.');
        } catch (\Throwable $e) {
            session()->flash('bom_error', 'Gagal menyimpan resep: ' . $e->getMessage());
        }
    }

    /** UC-06: tidak ada hapus fisik resep — hanya nonaktifkan, wajib alasan. */
    public function deleteBom(): void
    {
        if (!$this->serviceId || !($this->schema['ready'] ?? false)) return;

        $reason = trim($this->deactivateReason);
        if ($reason === '') {
            session()->flash('bom_error', 'Resep tidak dapat dihapus. Isi alasan bila ingin MENONAKTIFKAN resep aktif.');
            return;
        }

        $bom = DB::table('service_boms')->where('service_id', $this->serviceId)
            ->where($this->schema['b_active'] ?? 'is_active', true)->first();
        if (!$bom) { session()->flash('bom_warning', 'Tidak ada resep aktif untuk dinonaktifkan.'); return; }

        DB::table('service_boms')->where('id', $bom->id)->update([
            ($this->schema['b_active'] ?? 'is_active') => false,
            'updated_at' => now(),
        ]);

        DecisionOverride::record(
            'bom', 'ServiceBom', (int) $bom->id, 'BOM_DEACTIVATED',
            'Resep aktif dinonaktifkan tanpa pengganti.', $reason,
            ['service_id' => $this->serviceId, 'version' => $bom->version ?? null]
        );

        $this->deactivateReason = '';
        $this->selectService($this->serviceId);
        session()->flash('bom_success', 'Resep dinonaktifkan. Riwayat versi tetap tersimpan untuk jejak pesanan.');
    }

    public function openCopy(): void
    {
        if (!$this->serviceId) return;
        $this->showCopy = true;
        $this->copyQuery = '';
        $this->copyTargetId = null;
    }

    public function closeCopy(): void
    {
        $this->showCopy = false;
        $this->copyTargetId = null;
        $this->copyQuery = '';
    }

    public function applyCopy(): void
    {
        if (!$this->serviceId || !$this->copyTargetId || !($this->schema['ready'] ?? false)) {
            $this->addError('copy', 'Pilih layanan tujuan.');
            return;
        }
        if ((int) $this->copyTargetId === (int) $this->serviceId) {
            $this->addError('copy', 'Layanan tujuan tidak boleh sama dengan sumber.');
            return;
        }

        $rows = array_values(array_filter($this->items, fn($it) => !empty($it['material_id'])));
        if (empty($rows)) { $this->addError('copy', 'Resep sumber masih kosong.'); return; }

        $target = Service::find($this->copyTargetId);
        if (!$target) return;

        try {
            DB::transaction(function () use ($target, $rows) {
                if ($this->schema['b_active']) {
                    DB::table('service_boms')->where('service_id', $target->id)
                        ->update([$this->schema['b_active'] => false, 'updated_at' => now()]);
                }

                $version = ((int) DB::table('service_boms')->where('service_id', $target->id)->max('version')) + 1;

                $data = ['service_id' => $target->id, 'created_at' => now(), 'updated_at' => now()];
                if ($this->schema['b_name'])   $data[$this->schema['b_name']] = 'Resep ' . $target->name;
                if ($this->schema['b_code'])   $data[$this->schema['b_code']] = 'BOM-' . $target->id . '-v' . $version;
                if ($this->schema['b_active']) $data[$this->schema['b_active']] = true;
                if ($this->schema['b_notes'])  $data[$this->schema['b_notes']] = trim($this->bomNotes) ?: null;
                if ($this->schema['b_ver'])    $data[$this->schema['b_ver']] = $version;

                $bomId = DB::table('service_boms')->insertGetId($data);

                $itemCols = Schema::getColumnListing('service_bom_items');
                foreach ($rows as $i => $it) {
                    $row = [
                        $this->schema['fk'] => $bomId,
                        'material_id' => (int) $it['material_id'],
                        $this->schema['qty'] => round((float) $it['qty'], 4),
                    ];
                    if ($this->schema['scrap'])    $row[$this->schema['scrap']] = round((float) ($it['scrap'] ?? 0), 2);
                    if ($this->schema['unit'])     $row[$this->schema['unit']] = (string) ($it['unit'] ?: 'm2');
                    if ($this->schema['basis'])    $row[$this->schema['basis']] = (string) ($it['basis'] ?: 'area');
                    if ($this->schema['optional']) $row[$this->schema['optional']] = (bool) ($it['optional'] ?? false);
                    if ($this->schema['order'])    $row[$this->schema['order']] = $i;
                    if ($this->schema['notes'])    $row[$this->schema['notes']] = trim((string) ($it['notes'] ?? '')) ?: null;
                    if (in_array('created_at', $itemCols, true)) { $row['created_at'] = now(); $row['updated_at'] = now(); }
                    DB::table('service_bom_items')->insert($row);
                }
            });
        } catch (\Throwable $e) {
            session()->flash('bom_error', 'Gagal menyalin resep: ' . $e->getMessage());
            return;
        }

        $name = $target->name;
        $this->closeCopy();
        session()->flash('bom_success', 'Resep disalin ke ' . $name . ' sebagai versi baru.');
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = 'all';
        $this->onlyMissing = false;
        $this->sort = 'name';
    }

    public function render()
    {
        $ready = (bool) ($this->schema['ready'] ?? false);
        $catalog = $this->materials();
        $categories = Category::orderBy('name')->get(['id', 'name'])->map(fn($c) => ['id' => $c->id, 'name' => (string) $c->name])->all();
        $catMap = collect($categories)->keyBy('id');

        $bomMap = collect();
        $countMap = collect();
        if ($ready) {
            // hanya versi AKTIF yang dihitung sebagai "punya BOM"
            $bomMap = DB::table('service_boms')
                ->where($this->schema['b_active'] ?? 'is_active', true)
                ->orderByDesc('version')->get()->unique('service_id')->keyBy('service_id');
            $countMap = DB::table('service_bom_items')
                ->selectRaw($this->schema['fk'] . ' as bom_id, COUNT(*) as c')
                ->groupBy($this->schema['fk'])
                ->pluck('c', 'bom_id');
        }

        $all = Service::orderBy('name')->get();
        $services = [];
        $withBom = 0;
        $totalItems = 0;
        $usedMaterials = [];

        foreach ($all as $s) {
            $bom = $bomMap[$s->id] ?? null;
            $count = $bom ? (int) ($countMap[$bom->id] ?? 0) : 0;
            if ($bom && $count > 0) $withBom++;
            $totalItems += $count;

            $services[] = [
                'id' => $s->id,
                'name' => (string) $s->name,
                'category' => (string) ($catMap[$s->category_id]['name'] ?? 'Tanpa divisi'),
                'category_id' => $s->category_id,
                'price' => (float) ($s->price_per_m2 ?? 0),
                'active' => (bool) ($s->is_active ?? true),
                'has_bom' => (bool) $bom,
                'items' => $count,
                'bom_active' => (bool) $bom,
                'version' => $bom ? (int) ($bom->version ?? 1) : 0,
            ];
        }

        if ($ready) {
            foreach (DB::table('service_bom_items')->pluck('material_id') as $mid) $usedMaterials[(int) $mid] = true;
        }

        $term = mb_strtolower(trim($this->search));
        $list = array_values(array_filter($services, function ($s) use ($term) {
            if ($this->onlyMissing && $s['has_bom'] && $s['items'] > 0) return false;
            if ($this->categoryFilter !== 'all' && (string) $s['category_id'] !== (string) $this->categoryFilter) return false;
            if ($term === '') return true;
            return str_contains(mb_strtolower($s['name']), $term) || str_contains(mb_strtolower($s['category']), $term);
        }));

        usort($list, function ($a, $b) {
            if ($this->sort === 'missing') return [$a['items'] > 0 ? 1 : 0, $a['name']] <=> [$b['items'] > 0 ? 1 : 0, $b['name']];
            if ($this->sort === 'richest') return [$b['items'], $a['name']] <=> [$a['items'], $b['name']];
            if ($this->sort === 'category') return [$a['category'], $a['name']] <=> [$b['category'], $b['name']];
            return strcmp($a['name'], $b['name']);
        });

        $selected = null;
        $lines = [];
        $simTotalCost = 0.0;
        $simRevenue = 0.0;
        $simShort = 0;

        if ($this->serviceId) {
            $selected = collect($services)->firstWhere('id', $this->serviceId);
            if (!$selected) {
                $s = Service::find($this->serviceId);
                if ($s) {
                    $selected = [
                        'id' => $s->id, 'name' => (string) $s->name,
                        'category' => (string) ($catMap[$s->category_id]['name'] ?? 'Tanpa divisi'),
                        'category_id' => $s->category_id,
                        'price' => (float) ($s->price_per_m2 ?? 0),
                        'active' => (bool) ($s->is_active ?? true),
                        'has_bom' => $this->bomExists, 'items' => count($this->items),
                        'bom_active' => $this->bomActive, 'version' => $this->bomVersion,
                    ];
                }
            }

            $area = max(0, (float) str_replace(',', '.', $this->simArea));
            $qty = max(0, (int) $this->simQty);
            $simRevenue = round(($selected['price'] ?? 0) * $area * $qty, 2);

            foreach ($this->items as $i => $it) {
                $m = $catalog[$it['material_id']] ?? null;
                $perUnit = (float) ($it['qty'] ?? 0);
                $scrap = (float) ($it['scrap'] ?? 0);
                $basis = (string) ($it['basis'] ?? 'area');

                // Persamaan 2.1 + pembulatan: pcs ceil, m2/liter 4 desimal
                $tmp = new ServiceBomItem();
                $tmp->forceFill([
                    'quantity_per_unit' => $perUnit,
                    'scrap_percentage' => $scrap,
                    'unit' => (string) ($it['unit'] ?: 'm2'),
                    'basis_type' => $basis,
                ]);
                $calc = $tmp->calculateRequirement($area * $qty, $qty);

                $need = (float) $calc['gross_after_rounding'];
                $cost = round($need * ($m['price'] ?? 0), 2);
                $simTotalCost += $cost;
                $short = $m ? ($need > $m['net'] + 0.0001) : false;
                if ($short && !($it['optional'] ?? false)) $simShort++;

                $lines[] = [
                    'index' => $i,
                    'name' => $m['name'] ?? null,
                    'unit' => $m['unit'] ?? ($it['unit'] ?: 'm²'),
                    'basis' => $basis,
                    'per_unit' => $perUnit,
                    'scrap' => $scrap,
                    'gross' => (float) $calc['gross_before_rounding'],
                    'need' => $need,
                    'rounded' => (bool) $calc['rounding_applied'],
                    'price' => $m['price'] ?? 0,
                    'cost' => $cost,
                    'net' => $m['net'] ?? 0,
                    'short' => $short,
                    'inactive' => $m ? !$m['active'] : false,
                    'optional' => (bool) ($it['optional'] ?? false),
                ];
            }
        }

        $total = count($services);
        $copyTargets = [];
        if ($this->showCopy) {
            $q = mb_strtolower(trim($this->copyQuery));
            foreach ($services as $s) {
                if ($s['id'] === $this->serviceId) continue;
                if ($q !== '' && !str_contains(mb_strtolower($s['name']), $q) && !str_contains(mb_strtolower($s['category']), $q)) continue;
                $copyTargets[] = $s;
                if (count($copyTargets) >= 8) break;
            }
        }

        return view('livewire.admin.service-boms', [
            'ready' => $ready,
            'services' => $list,
            'categories' => $categories,
            'catalog' => $catalog,
            'selected' => $selected,
            'lines' => $lines,
            'copyTargets' => $copyTargets,
            'versions' => $this->versions,
            'bomLocked' => $this->bomLocked,
            'revisionMode' => $this->revisionMode,
            'stats' => [
                'services' => $total,
                'with_bom' => $withBom,
                'missing' => max(0, $total - $withBom),
                'items' => $totalItems,
                'materials' => count($usedMaterials),
                'coverage' => $total > 0 ? (int) round($withBom / $total * 100) : 0,
            ],
            'sim' => [
                'area' => (float) str_replace(',', '.', $this->simArea),
                'qty' => (int) $this->simQty,
                'cost' => round($simTotalCost, 2),
                'revenue' => $simRevenue,
                'ratio' => $simRevenue > 0 ? round($simTotalCost / $simRevenue * 100, 1) : 0,
                'short' => $simShort,
            ],
            'hasFilter' => $term !== '' || $this->categoryFilter !== 'all' || $this->onlyMissing,
        ]);
    }
}