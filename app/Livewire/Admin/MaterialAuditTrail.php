<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Material;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

#[Layout('components.layouts.admin')]
#[Title('Audit Trail Stok')]
class MaterialAuditTrail extends Component
{
    use WithPagination;

    public string $search = '';
    public string $materialFilter = 'all';
    public string $typeFilter = 'all';
    public string $subTypeFilter = 'all';
    public string $userFilter = 'all';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $preset = 'all';
    public string $sort = 'newest';
    public ?int $detailId = null;
    public bool $canSeeMoney = false;

    public array $cols = [];

    /** Sub-tipe yang dipakai sistem beserta label manusianya. */
    public const SUBTYPE_LABELS = [
        'opening_balance'     => 'Saldo awal',
        'increase'            => 'Penambahan',
        'decrease'            => 'Pengurangan',
        'write_off'           => 'Hapus buku',
        'production'          => 'Produksi',
        'rework'              => 'Cetak ulang',
        'sample_print'        => 'Contoh cetak',
        'machine_test'        => 'Uji mesin',
        'return_to_supplier'  => 'Retur pemasok',
        'damage_writeoff'     => 'Kerusakan',
        'expired_writeoff'    => 'Kedaluwarsa',
        'production_return'   => 'Kembali sisa produksi',
        'reservation'         => 'Reservasi',
        'reservation_release' => 'Lepas reservasi',
        'expired_release'     => 'Lepas karena kedaluwarsa',
        'opname_release'      => 'Lepas karena opname',
    ];

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'admin', 'produksi', 'production', 'gudang'], true)) {
            abort(403, 'Audit trail stok hanya untuk staf internal.');
        }
        $this->canSeeMoney = in_array($role, ['owner', 'super_admin', 'admin'], true);
        $this->cols = Schema::hasTable('material_movements') ? Schema::getColumnListing('material_movements') : [];
    }

    /** Lima jenis mutasi (Bagian 6). */
    public function types(): array
    {
        return [
            'in'         => ['Masuk', 'bg-signal-100 text-signal-700', 'bg-signal-400', 'up'],
            'out'        => ['Keluar', 'bg-red-100 text-red-700', 'bg-red-500', 'down'],
            'adjustment' => ['Penyesuaian', 'bg-sky-100 text-sky-700', 'bg-sky-500', 'equal'],
            'reserve'    => ['Reservasi', 'bg-amber-100 text-amber-800', 'bg-amber-400', 'lock'],
            'release'    => ['Lepas', 'bg-ice-200 text-brand-800', 'bg-ice-400', 'unlock'],
        ];
    }

    public function subtypeLabel(string $s): string
    {
        return self::SUBTYPE_LABELS[$s] ?? ($s !== '' ? $s : '—');
    }

    /** Tanda terhadap stok FISIK; reserve/release = 0. */
    private function movementSign(string $type, string $sub): int
    {
        return match (strtolower($type)) {
            'in' => 1,
            'out' => -1,
            'adjustment' => in_array($sub, ['decrease', 'write_off'], true) ? -1 : 1,
            default => 0,
        };
    }

    public function setPreset(string $p): void
    {
        $this->preset = $p;
        if ($p === 'all') {
            $this->dateFrom = '';
            $this->dateTo = '';
        } else {
            $days = (int) $p;
            $this->dateFrom = now()->subDays($days - 1)->toDateString();
            $this->dateTo = now()->toDateString();
        }
        $this->resetPage();
    }

    public function setTypeFilter(string $v): void { $this->typeFilter = $v; $this->resetPage(); }
    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingMaterialFilter(): void { $this->resetPage(); }
    public function updatingSubTypeFilter(): void { $this->resetPage(); }
    public function updatingUserFilter(): void { $this->resetPage(); }
    public function updatingDateFrom(): void { $this->preset = 'custom'; $this->resetPage(); }
    public function updatingDateTo(): void { $this->preset = 'custom'; $this->resetPage(); }
    public function updatingSort(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->materialFilter = 'all';
        $this->typeFilter = 'all';
        $this->subTypeFilter = 'all';
        $this->userFilter = 'all';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->preset = 'all';
        $this->sort = 'newest';
        $this->resetPage();
    }

    public function openDetail($id): void { $this->detailId = (int) $id; }
    public function closeDetail(): void { $this->detailId = null; }

    private function hasCol(string $c): bool
    {
        return in_array($c, $this->cols, true);
    }

    private function baseQuery()
    {
        $q = DB::table('material_movements');

        if ($this->materialFilter !== 'all') $q->where('material_id', (int) $this->materialFilter);
        if ($this->typeFilter !== 'all') $q->where('movement_type', $this->typeFilter);
        if ($this->subTypeFilter !== 'all' && $this->hasCol('sub_type')) $q->where('sub_type', $this->subTypeFilter);
        if ($this->userFilter !== 'all' && $this->hasCol('user_id')) $q->where('user_id', (int) $this->userFilter);
        if ($this->dateFrom !== '' && $this->hasCol('movement_date')) $q->whereDate('movement_date', '>=', $this->dateFrom);
        if ($this->dateTo !== '' && $this->hasCol('movement_date')) $q->whereDate('movement_date', '<=', $this->dateTo);

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%' . mb_strtolower($term) . '%';
            $matIds = Material::whereRaw('LOWER(name) LIKE ?', [$like])->pluck('id')->all();
            $q->where(function ($w) use ($like, $matIds) {
                $w->whereRaw('LOWER(coalesce(notes,\'\')) LIKE ?', [$like]);
                if ($this->hasCol('reference_type')) $w->orWhereRaw('LOWER(coalesce(reference_type,\'\')) LIKE ?', [$like]);
                if ($this->hasCol('sub_type')) $w->orWhereRaw('LOWER(coalesce(sub_type,\'\')) LIKE ?', [$like]);
                if ($this->hasCol('batch_number')) $w->orWhereRaw('LOWER(coalesce(batch_number,\'\')) LIKE ?', [$like]);
                if (!empty($matIds)) $w->orWhereIn('material_id', $matIds);
            });
        }

        return $q;
    }

    private function decorate($r, array $mats, array $users): array
    {
        $type = strtolower((string) ($r->movement_type ?? ''));
        $sub = (string) ($r->sub_type ?? '');
        $qty = (float) ($r->quantity ?? 0);
        $sign = $this->movementSign($type, $sub);
        $signed = $sign === 0 ? 0.0 : ($sign < 0 ? -abs($qty) : abs($qty));

        $refType = (string) ($r->reference_type ?? '');
        $refId = $r->reference_id ?? null;

        $link = null;
        if ($refId) {
            $t = strtolower($refType);
            if (in_array($t, ['order', 'orders'], true)) $link = 'order';
            elseif (in_array($t, ['purchasereceipt', 'purchase_receipt'], true)) $link = 'receipt';
        }

        $when = $r->movement_date ?? $r->created_at ?? null;
        $carbon = $when ? Carbon::parse($when) : null;

        $actorRole = $this->hasCol('actor_role') ? (string) ($r->actor_role ?? '') : '';
        $actor = (string) ($users[$r->user_id ?? 0] ?? ($actorRole === 'system' ? 'Sistem (Scheduler)' : 'Sistem'));

        return [
            'id' => (int) $r->id,
            'day' => $carbon ? $carbon->format('Y-m-d') : null,
            'day_label' => $carbon ? $carbon->translatedFormat('d M Y') : 'Tanpa tanggal',
            'time' => $carbon ? $carbon->format('H:i') : '—',
            'stamp' => $carbon ? $carbon->format('d M Y, H:i') : '—',
            'material' => (string) ($mats[$r->material_id]->name ?? 'Bahan dihapus'),
            'unit' => (string) ($r->unit ?? ($mats[$r->material_id]->unit ?? 'm²')),
            'type' => $type,
            'sub_type' => $sub !== '' ? $sub : '—',
            'sub_label' => $this->subtypeLabel($sub),
            'qty' => $qty,
            'signed' => $signed,
            'is_physical' => $sign !== 0,
            'unit_cost' => $this->canSeeMoney ? (float) ($r->unit_cost ?? 0) : 0.0,
            'value' => $this->canSeeMoney ? (float) ($r->total_cost ?? 0) : 0.0,
            'balance_after' => $this->hasCol('balance_after') ? (float) ($r->balance_after ?? 0) : null,
            'ref_type' => $refType ?: '—',
            'ref_id' => $refId,
            'ref_label' => trim($refType . ($refId ? ' #' . $refId : '')) ?: '—',
            'link' => $link,
            'notes' => (string) ($r->notes ?? ''),
            'user' => $actor,
            'actor_role' => $actorRole,
            'batch' => (string) ($r->batch_number ?? ''),
            'idempotency_key' => $this->hasCol('idempotency_key') ? (string) ($r->idempotency_key ?? '') : '',
        ];
    }

    private function maps(): array
    {
        $materials = Material::query()->get(['id', 'name', 'unit'])->keyBy('id')->all();
        $users = DB::table('users')->pluck('name', 'id')->all();
        return [$materials, $users];
    }

    private function exportHead(): array
    {
        $h = ['Waktu', 'Material', 'Jenis', 'Sub Tipe', 'Qty Bertanda', 'Satuan', 'Saldo Sesudah'];
        if ($this->canSeeMoney) $h = array_merge($h, ['Harga Satuan', 'Nilai']);
        return array_merge($h, ['Referensi', 'Batch', 'Pelaku', 'Catatan']);
    }

    private function exportLine(array $d, array $types): array
    {
        $line = [
            $d['stamp'], $d['material'], $types[$d['type']][0] ?? ucfirst($d['type']),
            $d['sub_label'], $d['signed'], $d['unit'], $d['balance_after'] ?? '—',
        ];
        if ($this->canSeeMoney) $line = array_merge($line, [$d['unit_cost'], $d['value']]);
        return array_merge($line, [$d['ref_label'], $d['batch'], $d['user'], $d['notes']]);
    }

    public function exportExcel()
    {
        [$mats, $users] = $this->maps();
        $rows = $this->baseQuery()->orderByDesc('id')->limit(5000)->get();
        $types = $this->types();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";
        $xml .= '<Styles><Style ss:ID="h"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#0A3F33" ss:Pattern="Solid"/></Style>'
              . '<Style ss:ID="n"><NumberFormat ss:Format="#,##0.00"/></Style></Styles>' . "\n";
        $xml .= '<Worksheet ss:Name="Audit Trail Stok"><Table>' . "\n";
        $xml .= '<Row>';
        foreach ($this->exportHead() as $h) $xml .= '<Cell ss:StyleID="h"><Data ss:Type="String">' . htmlspecialchars($h, ENT_XML1) . '</Data></Cell>';
        $xml .= '</Row>' . "\n";

        foreach ($rows as $r) {
            $cells = $this->exportLine($this->decorate($r, $mats, $users), $types);
            $xml .= '<Row>';
            foreach ($cells as $v) {
                $isNum = is_int($v) || is_float($v);
                $xml .= '<Cell' . ($isNum ? ' ss:StyleID="n"' : '') . '><Data ss:Type="' . ($isNum ? 'Number' : 'String') . '">'
                      . htmlspecialchars((string) $v, ENT_XML1) . '</Data></Cell>';
            }
            $xml .= '</Row>' . "\n";
        }
        $xml .= '</Table></Worksheet></Workbook>';

        return response()->streamDownload(function () use ($xml) { echo $xml; }, 'audit-trail-stok-' . now()->format('Ymd-His') . '.xls', [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function exportCsv()
    {
        [$mats, $users] = $this->maps();
        $rows = $this->baseQuery()->orderByDesc('id')->limit(5000)->get();
        $types = $this->types();
        $head = $this->exportHead();
        $canMoney = $this->canSeeMoney;

        return response()->streamDownload(function () use ($rows, $mats, $users, $types, $head, $canMoney) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head, ';');
            foreach ($rows as $r) {
                $d = $this->decorate($r, $mats, $users);
                $line = [
                    $d['stamp'], $d['material'], $types[$d['type']][0] ?? ucfirst($d['type']),
                    $d['sub_label'], number_format($d['signed'], 4, '.', ''), $d['unit'],
                    $d['balance_after'] === null ? '—' : number_format($d['balance_after'], 4, '.', ''),
                ];
                if ($canMoney) {
                    $line[] = number_format($d['unit_cost'], 2, '.', '');
                    $line[] = number_format($d['value'], 2, '.', '');
                }
                $line = array_merge($line, [$d['ref_label'], $d['batch'], $d['user'], $d['notes']]);
                fputcsv($out, $line, ';');
            }
            fclose($out);
        }, 'audit-trail-stok-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        if (empty($this->cols)) {
            return view('livewire.admin.material-audit-trail', [
                'ready' => false, 'rows' => [], 'paginator' => null, 'stats' => [], 'integrity' => [],
                'topMaterials' => [], 'subTypes' => [], 'actors' => [], 'materials' => [],
                'detail' => null, 'types' => $this->types(), 'hasFilter' => false, 'period' => 'Semua waktu',
                'canSeeMoney' => $this->canSeeMoney, 'subtypeLabels' => self::SUBTYPE_LABELS,
            ]);
        }

        [$mats, $users] = $this->maps();

        $adjOut = "('decrease','write_off')";
        $actorExpr = $this->hasCol('actor_role')
            ? "SUM(CASE WHEN user_id IS NULL AND COALESCE(actor_role,'') <> 'system' THEN 1 ELSE 0 END)"
            : "SUM(CASE WHEN user_id IS NULL THEN 1 ELSE 0 END)";

        $agg = $this->baseQuery()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN movement_type='in' THEN 1 ELSE 0 END) as c_in")
            ->selectRaw("SUM(CASE WHEN movement_type='out' THEN 1 ELSE 0 END) as c_out")
            ->selectRaw("SUM(CASE WHEN movement_type='adjustment' THEN 1 ELSE 0 END) as c_adj")
            ->selectRaw("SUM(CASE WHEN movement_type='reserve' THEN 1 ELSE 0 END) as c_res")
            ->selectRaw("SUM(CASE WHEN movement_type='release' THEN 1 ELSE 0 END) as c_rel")
            ->selectRaw("SUM(CASE WHEN movement_type='in' THEN quantity ELSE 0 END) as q_in")
            ->selectRaw("SUM(CASE WHEN movement_type='out' THEN quantity ELSE 0 END) as q_out")
            ->selectRaw("SUM(CASE WHEN movement_type='adjustment' AND sub_type NOT IN {$adjOut} THEN quantity ELSE 0 END) as q_adj_up")
            ->selectRaw("SUM(CASE WHEN movement_type='adjustment' AND sub_type IN {$adjOut} THEN quantity ELSE 0 END) as q_adj_down")
            ->selectRaw("SUM(CASE WHEN movement_type='reserve' THEN quantity ELSE 0 END) as q_res")
            ->selectRaw("SUM(CASE WHEN movement_type='release' THEN quantity ELSE 0 END) as q_rel")
            ->selectRaw("SUM(CASE WHEN movement_type='in' THEN total_cost ELSE 0 END) as v_in")
            ->selectRaw("SUM(CASE WHEN movement_type='out' THEN total_cost ELSE 0 END) as v_out")
            ->selectRaw("SUM(CASE WHEN movement_type='adjustment' AND sub_type NOT IN {$adjOut} THEN total_cost ELSE 0 END) as v_adj_up")
            ->selectRaw("SUM(CASE WHEN movement_type='adjustment' AND sub_type IN {$adjOut} THEN total_cost ELSE 0 END) as v_adj_down")
            ->selectRaw("{$actorExpr} as no_actor")
            ->selectRaw("SUM(CASE WHEN reference_type IS NULL OR reference_type='' THEN 1 ELSE 0 END) as no_ref")
            ->selectRaw("SUM(CASE WHEN movement_type IN ('in','out','adjustment') AND COALESCE(total_cost,0)=0 AND COALESCE(quantity,0)>0 THEN 1 ELSE 0 END) as no_value")
            ->selectRaw("SUM(CASE WHEN user_id IS NULL THEN 1 ELSE 0 END) as system_rows")
            ->first();

        $stats = [
            'total' => (int) ($agg->total ?? 0),
            'c_in' => (int) ($agg->c_in ?? 0), 'c_out' => (int) ($agg->c_out ?? 0), 'c_adj' => (int) ($agg->c_adj ?? 0),
            'c_res' => (int) ($agg->c_res ?? 0), 'c_rel' => (int) ($agg->c_rel ?? 0),
            'q_in' => (float) ($agg->q_in ?? 0), 'q_out' => (float) ($agg->q_out ?? 0),
            'q_adj_up' => (float) ($agg->q_adj_up ?? 0), 'q_adj_down' => (float) ($agg->q_adj_down ?? 0),
            'q_res' => (float) ($agg->q_res ?? 0), 'q_rel' => (float) ($agg->q_rel ?? 0),
            'v_in' => (float) ($agg->v_in ?? 0), 'v_out' => (float) ($agg->v_out ?? 0),
            'v_adj_up' => (float) ($agg->v_adj_up ?? 0), 'v_adj_down' => (float) ($agg->v_adj_down ?? 0),
            'system_rows' => (int) ($agg->system_rows ?? 0),
        ];
        // Netto FISIK: reserve/release tidak mengubah stok
        $stats['net_qty'] = round($stats['q_in'] - $stats['q_out'] + $stats['q_adj_up'] - $stats['q_adj_down'], 4);
        $stats['net_value'] = round($stats['v_in'] - $stats['v_out'] + $stats['v_adj_up'] - $stats['v_adj_down'], 2);
        // Kompatibilitas blade lama
        $stats['q_adj'] = round($stats['q_adj_up'] - $stats['q_adj_down'], 4);
        $stats['v_adj'] = round($stats['v_adj_up'] - $stats['v_adj_down'], 2);

        $integrity = [
            'no_user' => (int) ($agg->no_actor ?? 0),
            'no_ref' => (int) ($agg->no_ref ?? 0),
            'no_value' => (int) ($agg->no_value ?? 0),
        ];
        $integrity['total'] = $integrity['no_user'] + $integrity['no_ref'] + $integrity['no_value'];

        $topRaw = $this->baseQuery()
            ->selectRaw('material_id, COUNT(*) as c, SUM(quantity) as q, SUM(total_cost) as v')
            ->groupBy('material_id')->orderByDesc('c')->limit(6)->get();
        $topMax = (int) ($topRaw->max('c') ?? 0);
        $topMaterials = $topRaw->map(fn($t) => [
            'name' => (string) ($mats[$t->material_id]->name ?? 'Bahan dihapus'),
            'count' => (int) $t->c,
            'qty' => (float) $t->q,
            'value' => $this->canSeeMoney ? (float) $t->v : 0.0,
            'bar' => $topMax > 0 ? max(4, (int) round($t->c / $topMax * 100)) : 4,
        ])->all();

        $subTypes = $this->hasCol('sub_type')
            ? DB::table('material_movements')->whereNotNull('sub_type')->distinct()->orderBy('sub_type')->pluck('sub_type')->all()
            : [];

        $actorIds = $this->hasCol('user_id')
            ? DB::table('material_movements')->whereNotNull('user_id')->distinct()->pluck('user_id')->all()
            : [];
        $actors = [];
        foreach ($actorIds as $uid) if (isset($users[$uid])) $actors[] = ['id' => (int) $uid, 'name' => (string) $users[$uid]];
        usort($actors, fn($a, $b) => strcmp($a['name'], $b['name']));

        $paginator = $this->baseQuery()
            ->orderBy('movement_date', $this->sort === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', $this->sort === 'oldest' ? 'asc' : 'desc')
            ->paginate(20);

        $rows = [];
        foreach ($paginator as $r) $rows[] = $this->decorate($r, $mats, $users);

        $detail = null;
        if ($this->detailId) {
            $r = DB::table('material_movements')->find($this->detailId);
            if ($r) {
                $detail = $this->decorate($r, $mats, $users);
                $detail['raw'] = [
                    'movement_id' => (int) $r->id,
                    'material_id' => (int) $r->material_id,
                    'movement_date' => (string) ($r->movement_date ?? '—'),
                    'balance_after' => $this->hasCol('balance_after') ? (string) ($r->balance_after ?? '—') : '—',
                    'idempotency_key' => $this->hasCol('idempotency_key') ? (string) ($r->idempotency_key ?? '—') : '—',
                    'created_at' => isset($r->created_at) ? Carbon::parse($r->created_at)->format('d M Y, H:i:s') : '—',
                ];
            }
        }

        $period = $this->preset === 'all'
            ? 'Semua waktu'
            : ($this->dateFrom && $this->dateTo
                ? Carbon::parse($this->dateFrom)->format('d M Y') . ' – ' . Carbon::parse($this->dateTo)->format('d M Y')
                : 'Rentang khusus');

        if (!$this->canSeeMoney) {
            foreach (['v_in', 'v_out', 'v_adj_up', 'v_adj_down', 'v_adj', 'net_value'] as $k) $stats[$k] = 0.0;
        }

        return view('livewire.admin.material-audit-trail', [
            'ready' => true,
            'rows' => $rows,
            'paginator' => $paginator,
            'stats' => $stats,
            'integrity' => $integrity,
            'topMaterials' => $topMaterials,
            'subTypes' => $subTypes,
            'actors' => $actors,
            'materials' => Material::orderBy('name')->get(['id', 'name'])->map(fn($m) => ['id' => $m->id, 'name' => (string) $m->name])->all(),
            'detail' => $detail,
            'types' => $this->types(),
            'subtypeLabels' => self::SUBTYPE_LABELS,
            'canSeeMoney' => $this->canSeeMoney,
            'period' => $period,
            'hasFilter' => $this->search !== '' || $this->materialFilter !== 'all' || $this->typeFilter !== 'all'
                || $this->subTypeFilter !== 'all' || $this->userFilter !== 'all' || $this->dateFrom !== '' || $this->dateTo !== '',
        ]);
    }
}