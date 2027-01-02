<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;
use App\Models\Material;
use App\Models\Service;
use App\Models\Size;
use App\Models\PurchaseRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Layout('components.layouts.admin')]
#[Title('Antrian Produksi')]
class ProductionQueue extends Component
{
    public string $search = '';
    public string $stage = 'all';
    public string $sort = 'priority';

    public ?int $incidentOrderId = null;
    public string $incidentReason = 'material_short';
    public string $incidentNote = '';
    public ?int $qcOrderId = null;
    public array $qcRows = [];
    public ?int $qcCrisisOrderId = null;
    public array $qcCrisisBatches = [];
    public ?int $qcCrisisBatchId = null;
    public string $qcCrisisQty = '';
    public string $qcCrisisReason = '';
    public string $startOverrideReason = '';

    public ?int $shipBatchId = null;
    public string $shipQty = '';
    public string $shipReason = '';
    public ?int $readyOrderId = null;
    public string $readyMethod = 'kirim';
    public string $readySchedule = '';
    public string $readyNote = '';

    private const QUEUE = ['paid', 'processing', 'qc', 'shipping'];

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'produksi', 'production'], true)) {
            abort(403, 'Halaman ini hanya untuk tim produksi dan owner.');
        }
        $this->stage = (string) request('stage', $this->stage);
        $this->search = (string) request('q', $this->search);
    }

    public function reasons(): array
    {
        return [
            'material_short'  => 'Bahan baku kurang / habis',
            'material_defect' => 'Bahan cacat atau tidak sesuai',
            'machine'         => 'Mesin bermasalah / maintenance',
            'design'          => 'File desain rusak / resolusi rendah',
            'customer'        => 'Menunggu konfirmasi pelanggan',
            'other'           => 'Kendala lain',
        ];
    }

    public function setStage(string $value): void { $this->stage = $value; }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->stage = 'all';
        $this->sort = 'priority';
    }

    public function openIncident(int $orderId): void
    {
        $order = Order::whereIn('status', self::QUEUE)->find($orderId);
        if (!$order) return;

        $this->incidentOrderId = $order->id;
        $this->incidentReason = 'material_short';
        $this->incidentNote = '';
        $this->resetErrorBag(['incidentNote']);
    }

    public function closeIncident(): void
    {
        $this->incidentOrderId = null;
        $this->incidentNote = '';
        $this->resetErrorBag(['incidentNote']);
    }

    public function submitIncident(): void
    {
        $this->validate([
            'incidentReason' => 'required|string',
            'incidentNote'   => 'required|string|min:5|max:500',
        ], [
            'incidentNote.required' => 'Jelaskan kendalanya agar tim lain bisa menindaklanjuti.',
            'incidentNote.min'      => 'Penjelasan minimal 5 karakter.',
            'incidentNote.max'      => 'Penjelasan maksimal 500 karakter.',
        ]);

        $order = Order::whereIn('status', self::QUEUE)->find($this->incidentOrderId);
        if (!$order) { $this->closeIncident(); return; }

        $label = $this->reasons()[$this->incidentReason] ?? 'Kendala lain';
        $stamp = now()->format('d M Y H:i');
        $actor = (string) (auth()->user()->name ?? 'Staf');
        $line  = "[KENDALA {$stamp}] {$label} · " . trim($this->incidentNote) . " (oleh {$actor})";

        DB::transaction(function () use ($order, $label, $line) {
            $order->priority = 'priority';   // CHECK DB: normal|priority|express
            $order->notes = trim((string) $order->notes) === '' ? $line : trim((string) $order->notes) . "\n" . $line;
            $order->save();

            if (Schema::hasTable('production_incidents')) {
                try {
                    $cols = Schema::getColumnListing('production_incidents');
                    $map = [
                        'order_id'    => $order->id,
                        'reported_by' => auth()->id(),
                        'user_id'     => auth()->id(),
                        'type'        => $this->incidentReason,
                        'category'    => $this->incidentReason,
                        'reason'      => $label,
                        'title'       => $label,
                        'description' => trim($this->incidentNote),
                        'notes'       => trim($this->incidentNote),
                        'note'        => trim($this->incidentNote),
                        'status'      => 'open',
                        'severity'    => 'high',
                    ];
                    $data = [];
                    foreach ($map as $k => $v) {
                        if (in_array($k, $cols, true) && !is_null($v)) $data[$k] = $v;
                    }
                    if (in_array('created_at', $cols, true)) $data['created_at'] = now();
                    if (in_array('updated_at', $cols, true)) $data['updated_at'] = now();
                    if (isset($data['order_id'])) DB::table('production_incidents')->insert($data);
                } catch (\Throwable $e) {
                }
            }
        });

        $this->closeIncident();
        session()->flash('queue_success', 'Kendala dilaporkan. Pesanan ' . $order->invoice_number . ' ditandai prioritas tinggi.');
    }
public function confirmPrint(int $orderId): void
{
$__oid = (int) (func_get_args()[0] ?? 0);
        if ($__oid && auth()->check()) {
            $__o = \App\Models\Order::find($__oid);
            if ($__o && !$__o->spk_number) {
                $__o->forceFill([
                    'spk_number'  => 'SPK-'.now()->format('Ymd').'-'.str_pad((string)$__o->id,4,'0',STR_PAD_LEFT),
                    'assigned_to' => auth()->id(),
                    'assigned_at' => now(),
                ])->save();
            } elseif ($__o && !$__o->assigned_to) {
                $__o->forceFill(['assigned_to'=>auth()->id(),'assigned_at'=>now()])->save();
            }
        }
        $order = Order::where('status', 'paid')->find($orderId);
        if (!$order) {
            session()->flash('queue_error', 'Pesanan tidak berada pada tahap antre konfirmasi.');
            return;
        }

        $D = \App\Support\Decimal::class;
        $started = 0; $diambil = 0;

        try {
            DB::transaction(function () use ($order, $D, &$started, &$diambil) {
                $itemIds = $order->items()->pluck('id');
                $batches = \App\Models\ProductionBatch::whereIn('order_item_id', $itemIds)
                    ->where('status', '!=', 'cancelled')->orderBy('id')->lockForUpdate()->get();

                if ($batches->isEmpty()) {
                    throw new \RuntimeException('Pesanan belum disinkronisasi MRP. Verifikasi pembayaran ulang terlebih dahulu.');
                }

                $eng = app(\App\Services\MrpEngine::class);
                $waiting = [];
                $started = 0;
                $diambil = 0;

                foreach ($batches as $b) {
                    if (!in_array($b->status, ['pending', 'waiting_material', 'rework'], true)) continue;

                    $reqs = $b->requirements()->get();
                    if ($reqs->isEmpty()) { $waiting[] = $b; continue; }

                    $hasShortage = $reqs->contains(fn ($r) => $D::isPos($r->shortage_quantity));
                    if ($hasShortage) { $waiting[] = $b; continue; }

                    foreach ($reqs as $r) {
                        $need = $D::sub($r->gross_after_rounding, $r->issued_quantity);
                        if (!$D::isPos($need)) continue;

                        $eng->issueMaterial(
                            $b, $r->material_id, $need, null, null,
                            'print:' . $b->id . ':' . $r->material_id . ':' . $b->rework_cycle
                        );
                        $diambil++;
                    }

                    $b->update([
                        'status' => 'in_progress',
                        'readiness_status' => \App\Models\ProductionBatch::READINESS_READY,
                        'started_at' => $b->started_at ?? now(),
                    ]);
                    $started++;
                }

                // PR-03: kekurangan bahan = peringatan + alasan, bukan blokir keras
                if (!empty($waiting)) {
                    $reason = trim($this->startOverrideReason);
                    if ($reason === '') {
                        throw new \RuntimeException(
                            'Bahan kurang untuk batch: ' . collect($waiting)->pluck('batch_number')->implode(', ')
                            . '. Isi alasan keputusan untuk tetap memulai, atau tunggu bahan datang.'
                        );
                    }
                    foreach ($waiting as $b) {
                        \App\Models\DecisionOverride::record(
                            'production', 'ProductionBatch', $b->id, 'START_WITH_SHORTAGE',
                            'Memulai produksi meski bahan kurang.', $reason,
                            ['shortage' => $b->requirements()->sum('shortage_quantity')]
                        );
                        $b->update(['status' => 'in_progress', 'started_at' => now()]);
                    }
                }

                if ($started === 0 && empty($waiting)) {
                    throw new \RuntimeException(
                        'Tidak ada batch yang dapat dimulai. Status batch saat ini: '
                        . $batches->pluck('status')->unique()->implode(', ')
                    );
                }

                $from = $order->status;
                $order->forceFill(['status' => 'processing'])->save();
                $this->logHistory($order, $from, 'processing', 'Konfirmasi ambil bahan & mulai cetak.');
            });
        } catch (\Throwable $e) {
            session()->flash('queue_error', $e->getMessage());
            return;
        }

        $this->startOverrideReason = '';
        session()->flash('queue_success', $diambil > 0
            ? 'Bahan dipotong pada ' . $started . ' batch (' . $diambil . ' komponen). Pesanan ' . $order->invoice_number . ' masuk tahap cetak.'
            : 'Pesanan ' . $order->invoice_number . ' masuk tahap cetak dengan alasan keputusan. Bahan belum dipotong karena kurang.' );
    }

        public function sendReworkToQc(int $batchId): void
    {
        $D = \App\Support\Decimal::class;
        try {
            DB::transaction(function () use ($batchId, $D) {
                $b = \App\Models\ProductionBatch::where('id', $batchId)
                    ->whereNotIn('status', ['done', 'cancelled'])->lockForUpdate()->first();
                if (!$b || $b->status !== 'in_progress' || !$D::isPos($b->qc_defect_pending)) {
                    throw new \RuntimeException('Batch bukan cetak ulang yang sedang dicetak. Muat ulang halaman.');
                }
                $b->update(['status' => 'qc_pending']);
                $o = $b->orderItem ? $b->orderItem->order : null;
                if ($o) $this->logHistory($o, $o->status, $o->status, 'Cetak ulang batch ' . $b->batch_number . ' selesai - menunggu pemeriksaan QC.');
            });
        } catch (\Throwable $e) { session()->flash('queue_error', $e->getMessage()); return; }
        session()->flash('queue_success', 'Cetak ulang selesai. Batch pindah ke tab Quality Control - tekan Cek QC di sana untuk membuka form.');
    }
public function sendToQc(int $orderId): void
    {
        $order = Order::where('status', 'processing')->find($orderId);
        if (!$order) return;

        DB::transaction(function () use ($order) {
            $from = $order->status;
            $order->status = 'qc';
            $order->save();
            $this->logHistory($order, $from, 'qc', 'Cetak selesai, dikirim ke Quality Control.');
        });

        session()->flash('queue_success', 'Pesanan ' . $order->invoice_number . ' dikirim ke Quality Control.');
    }

    public function passQc(int $orderId): void
    {
        $order = Order::where('status', 'qc')->with('items')->find($orderId);
        if (!$order) { session()->flash('queue_error', 'Pesanan ini sudah tidak berada di tahap QC (sudah diproses sebelumnya).'); return; }
        $D = \App\Support\Decimal::class;
        $batches = \App\Models\ProductionBatch::whereIn('order_item_id', $order->items->pluck('id'))
            ->whereNotIn('status', ['cancelled', 'delivered', 'selesai_parsial'])->orderBy('id')->get();
        if ($batches->isEmpty()) { session()->flash('queue_error', 'Tidak ada batch aktif. Sinkronkan MRP terlebih dahulu.'); return; }
        foreach ($batches as $b) {
            $rem = $D::sub($b->quantity, $b->qc_passed_quantity);
            if ($D::isPos($rem) || $D::isPos($D::of($b->qc_defect_pending))) {
                session()->flash('queue_error', 'Masih ada unit belum diperiksa atau cacat. Lakukan Cek QC dulu sebelum meluluskan.');
                $this->cekQc($orderId);
                return;
            }
        }
        DB::transaction(function () use ($order) {
            $from = $order->status;
            $order->forceFill(['status' => 'shipping'])->save();
            $this->logHistory($order, $from, 'shipping', 'Lulus QC, siap dikirim / diambil pelanggan.');
        });
        session()->flash('queue_success', 'Pesanan ' . $order->invoice_number . ' lulus QC dan siap dikirim / diambil.');
    }



    private function batchQcReady($b): bool
    {
        if (in_array($b->status, ['done', 'cancelled', 'delivered', 'selesai_parsial'], true)) return false;
        if ($b->status === 'qc_pending') return true;
        $isRework = ((int) $b->rework_cycle > 0) || \App\Support\Decimal::isPos($b->qc_defect_pending);
        if ($isRework) return false;
        return true;
    }
    public function openQc(int $orderId): void
    {
        $this->openQcRaw($orderId);
        $D = \App\Support\Decimal::class;
        $this->qcRows = array_values(array_filter($this->qcRows, function ($r) use ($D) {
            $b = \App\Models\ProductionBatch::find($r['batch_id']);
            return $b && $this->batchQcReady($b) && $D::isPos($D::sub($b->quantity, $b->qc_passed_quantity));
        }));
// QC-FIRST-FALLBACK
        if (empty($this->qcRows)) {
            $o = Order::where('status', 'qc')->with('items')->find($orderId);
            if ($o) {
                $D = \App\Support\Decimal::class;
                $rows = [];
                $bs = \App\Models\ProductionBatch::whereIn('order_item_id', $o->items->pluck('id'))->whereNotIn('status', ['done', 'cancelled', 'delivered', 'selesai_parsial'])->orderBy('id')->get();
                foreach ($bs as $bb) {
                    $rem = $D::sub($bb->quantity, $bb->qc_passed_quantity);
                    if (!$D::isPos($rem) || !$this->batchQcReady($bb)) continue;
                    $rows[] = ['batch_id' => $bb->id, 'batch_number' => $bb->batch_number, 'cycle' => (int) $bb->rework_cycle + 1, 'remaining' => $D::fmt($rem), 'passed' => $D::fmt($rem), 'defect' => '0', 'notes' => ''];
                }
                if ($rows) { $this->qcRows = $rows; $this->qcOrderId = $orderId; }
            }
        }
        if (empty($this->qcRows)) $this->qcOrderId = null;
    }
    public function openQcRaw(int $orderId): void
    {
        $order = Order::where('status', 'qc')->with('items')->find($orderId);
        if (!$order) return;

        $batches = \App\Models\ProductionBatch::whereIn('order_item_id', $order->items->pluck('id'))
            ->whereNotIn('status', ['done', 'cancelled'])->orderBy('id')->get();

        if ($batches->isEmpty()) {
            session()->flash('queue_error', 'Tidak ada batch aktif untuk diperiksa.');
            return;
        }

        $D = \App\Support\Decimal::class;
        $this->qcOrderId = $order->id;
        $this->qcRows = $batches->map(fn ($b) => [
            'batch_id' => $b->id,
            'batch_number' => (string) $b->batch_number,
            'cycle' => (int) $b->rework_cycle + 1,
            'remaining' => $D::sub($b->quantity, $b->qc_passed_quantity),
            'passed' => $D::sub($b->quantity, $b->qc_passed_quantity),
            'defect' => '0',
            'notes' => '',
        ])->all();
        $this->resetErrorBag();
    }

    public function closeQc(): void
    {
        $this->qcOrderId = null;
        $this->qcRows = [];
        $this->resetErrorBag();
    }

    public function updatedQcRows($value, $key): void
    {
        $parts = explode('.', (string) $key);
        $i = (int) ($parts[0] ?? -1);
        if (!isset($this->qcRows[$i]) || ($parts[1] ?? '') !== 'passed') return;

        $D = \App\Support\Decimal::class;
        $p = $D::of($this->qcRows[$i]['passed']);
        if ($D::isNeg($p)) $p = '0';
        if ($D::cmp($p, $this->qcRows[$i]['remaining']) > 0) $p = $this->qcRows[$i]['remaining'];

        $this->qcRows[$i]['passed'] = $p;
        $this->qcRows[$i]['defect'] = $D::sub($this->qcRows[$i]['remaining'], $p);
    }

        public function submitQcTidakLulus(): void
    {
        foreach ($this->qcRows as $i => $r) {
            $this->qcRows[$i]['passed'] = '0';
            $this->qcRows[$i]['defect'] = $r['remaining'];
        }
        $this->submitQc();
    }
    public function gotoBranch(string $code): void
    {
        $this->stage = 'processing';
        $this->search = $code;
        $this->js("setTimeout(function(){var el=document.querySelector('[data-pq-branch]');if(el){el.scrollIntoView({behavior:'smooth',block:'center'});el.classList.add('ring-4','ring-signal-400');setTimeout(function(){el.classList.remove('ring-4','ring-signal-400');},2200);}},150);");
    }
    public function cekQc(int $orderId): void
    {
        $this->openQc($orderId);
        if (!empty($this->qcRows)) return;
        $order = Order::with('items')->find($orderId);
        if (!$order) { $this->closeQc(); return; }
        $batches = \App\Models\ProductionBatch::whereIn('order_item_id', $order->items->pluck('id'))
            ->whereNotIn('status', ['cancelled'])->where('qc_passed_quantity', '>', 0)->orderBy('id')->get();
        if ($batches->isEmpty()) { $this->closeQc(); session()->flash('queue_error', 'Tidak ada unit lulus yang dapat dikoreksi.'); return; }
        $this->qcOrderId = null;
        $this->qcCrisisOrderId = $orderId;
        $this->qcCrisisBatches = $batches->map(fn ($x) => ['id' => $x->id, 'batch_number' => $x->batch_number, 'passed' => $x->qc_passed_quantity])->all();
        $this->qcCrisisBatchId = $batches->first()->id;
        $this->qcCrisisQty = (string) $batches->first()->qc_passed_quantity;
        $this->qcCrisisReason = '';
    }

    public function closeCrisis(): void
    {
        $this->qcCrisisOrderId = null; $this->qcCrisisBatches = []; $this->qcCrisisBatchId = null;
        $this->qcCrisisQty = ''; $this->qcCrisisReason = ''; $this->resetErrorBag();
    }

    public function updatedQcCrisisBatchId($v): void
    {
        foreach ($this->qcCrisisBatches as $cb) if ((int) $cb['id'] === (int) $v) { $this->qcCrisisQty = (string) $cb['passed']; return; }
    }

    public function submitQcCrisis(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin'], true)) { $this->addError('qcCrisisReason', 'Hanya Owner / Super Admin yang dapat membuka koreksi krisis.'); return; }
        if (trim($this->qcCrisisReason) === '') { $this->addError('qcCrisisReason', 'Alasan krisis wajib diisi.'); return; }
        $D = \App\Support\Decimal::class;
        $q = $D::of($this->qcCrisisQty);
        if (!$D::isPos($q)) { $this->addError('qcCrisisQty', 'Jumlah harus lebih dari nol.'); return; }
        $orderId = $this->qcCrisisOrderId; $batchId = $this->qcCrisisBatchId; $reason = trim($this->qcCrisisReason);
        try {
            DB::transaction(function () use ($orderId, $batchId, $q, $reason, $D) {
                $b = \App\Models\ProductionBatch::where('id', $batchId)->lockForUpdate()->first();
                $order = Order::find($orderId);
                if (!$b || !$order) throw new \RuntimeException('Batch / pesanan tidak ditemukan.');
                $passed = $D::of($b->qc_passed_quantity);
                if ($D::cmp($q, $passed) > 0) throw new \RuntimeException('Jumlah melebihi unit yang lulus.');
                $b->forceFill([
                    'qc_passed_quantity' => $D::sub($passed, $q),
                    'qc_defect_pending' => $D::add($D::of($b->qc_defect_pending), $q),
                    'status' => 'qc_pending',
                ])->save();
                if ($order->status !== 'qc') { $from = $order->status; $order->forceFill(['status' => 'qc'])->save(); $this->logHistory($order, $from, 'qc', 'Koreksi krisis QC: pesanan dikembalikan ke QC.'); }
                $this->logHistory($order, 'qc', 'qc', 'Koreksi krisis QC batch ' . $b->batch_number . ': ' . $D::fmt($q) . ' unit lulus dikembalikan ke antrean QC (qc_pending). Alasan: ' . $reason);
                try {
                    DB::transaction(function () use ($orderId, $batchId, $reason, $q, $D, $b) {
                        if (!class_exists(\App\Models\DecisionOverride::class)) return;
                        \App\Models\DecisionOverride::create([
                            'actor_id' => auth()->id(), 'actor_role' => (string) (auth()->user()->role ?? ''),
                            'module' => 'production', 'entity_type' => 'production_batch', 'entity_id' => $batchId,
                            'warning_code' => 'QC_REOPEN_CRISIS',
                            'message' => 'Koreksi krisis QC: ' . $D::fmt($q) . ' unit lulus batch ' . $b->batch_number . ' dikembalikan ke antrean QC.',
                            'reason' => $reason,
                            'context_json' => json_encode(['order_id' => $orderId, 'batch_id' => $batchId, 'qty' => (string) $q]),
                        ]);
                    });
                } catch (\Throwable $e) { /* best-effort */ }
            });
        } catch (\Throwable $e) { $this->addError('qcCrisisQty', $e->getMessage()); return; }
        $this->qcReinspect = [];
        $this->closeCrisis();
        $this->openQc($orderId);
        session()->flash('queue_success', 'Koreksi krisis: unit kembali ke antrean QC. Isi Lulus / Cacat lalu Simpan; Batal tetap menahan di QC.');
    }

public function submitQc(): void
    {
        // QC-GATE-PRE: tolak batch yang belum siap QC
        $D0 = \App\Support\Decimal::class;
        foreach ($this->qcRows as $i0 => $r0) {
            $b0 = \App\Models\ProductionBatch::find($r0['batch_id']);
            $re0 = $this->qcReinspect[$r0['batch_id']] ?? null;
            if ($b0 && $re0 === null && !$this->batchQcReady($b0)) { $this->addError('qcRows.' . $i0 . '.passed', 'Batch belum selesai cetak / belum masuk QC.'); return; }
        }

        $order = Order::where('status', 'qc')->with('items')->find($this->qcOrderId);
        if (!$order || empty($this->qcRows)) { $this->closeQc(); return; }

        $D = \App\Support\Decimal::class;

        foreach ($this->qcRows as $i => $r) {
            $p = $D::of($r['passed']);
            if ($D::isNeg($p) || $D::cmp($p, $r['remaining']) > 0) {
                $this->addError('qcRows.' . $i . '.passed', 'Lulus harus 0 s.d. ' . $r['remaining'] . '.');
                return;
            }
            if ($D::isPos($D::sub($r['remaining'], $p)) && trim((string) $r['notes']) === '') {
                $this->addError('qcRows.' . $i . '.notes', 'Ada cacat: jelaskan jenis cacat & tindakan.');
                return;
            }
        }

        $svc = app(\App\Services\QcInspectionService::class);
        $rework = 0; $owner = 0;

        try {
            DB::transaction(function () use ($svc, $D, &$rework, &$owner) {
                foreach ($this->qcRows as $r) {
                    $b = \App\Models\ProductionBatch::find($r['batch_id']);
                    if (!$b) continue;
                    $p = $D::of($r['passed']);
                    $def = $D::sub($r['remaining'], $p);
                    $res = $svc->inspect($b, $r['remaining'], $p, $def, null, trim((string) $r['notes']) ?: null);
                    if (!empty($res['owner_decision'])) $owner++;
                    elseif ($D::isPos($def)) $rework++;
                }
            });
        } catch (\Throwable $e) {
            session()->flash('queue_error', 'QC gagal dicatat: ' . $e->getMessage());
            return;
        }

        $sisa = \App\Models\ProductionBatch::whereIn('order_item_id', $order->items->pluck('id'))
            ->whereNotIn('status', ['done', 'cancelled'])->count();

        if (false) { // QC_RETAIN: maju ke shipping hanya lewat passQc
            DB::transaction(function () use ($order) {
                $from = $order->status;
                $order->forceFill(['status' => 'shipping'])->save();
                $this->logHistory($order, $from, 'shipping', 'Semua batch lulus QC.');
            });
            session()->flash('queue_success', 'Semua batch lulus QC. Pesanan ' . $order->invoice_number . ' siap dikirim.');
        } else {
            $msg = [];
            if ($rework) $msg[] = $rework . ' batch cetak ulang (bahan direservasi ulang)';
            if ($owner)  $msg[] = $owner . ' batch menunggu keputusan Owner';
            session()->flash('queue_success', 'QC tercatat: ' . implode('; ', $msg) . '. Pesanan tetap di tahap QC.');
        }

        $this->closeQc();
    }

    private function logHistory(Order $order, string $from, string $to, string $note): void
    {
        if (!Schema::hasTable('order_histories')) return;

        try {
            $cols = Schema::getColumnListing('order_histories');
            $map = [
                'order_id'    => $order->id,
                'user_id'     => auth()->id(),
                'changed_by'  => auth()->id(),
                'from_status' => $from,
                'old_status'  => $from,
                'to_status'   => $to,
                'new_status'  => $to,
                'status'      => $to,
                'notes'       => $note,
                'note'        => $note,
                'description' => $note,
            ];
            $data = [];
            foreach ($map as $k => $v) {
                if (in_array($k, $cols, true) && !is_null($v)) $data[$k] = $v;
            }
            if (in_array('created_at', $cols, true)) $data['created_at'] = now();
            if (in_array('updated_at', $cols, true)) $data['updated_at'] = now();
            if (isset($data['order_id'])) DB::table('order_histories')->insert($data);
        } catch (\Throwable $e) {
        }
    }

    private function itemNeed($item): float
    {
        $batchIds = \App\Models\ProductionBatch::where('order_item_id', $item->id)
            ->where('status', '!=', 'cancelled')->pluck('id');

        if ($batchIds->isEmpty()) return round((float) $item->area_m2, 4);

        $rows = \App\Models\BatchMaterialRequirement::whereIn('production_batch_id', $batchIds)
            ->where('material_id', $item->material_id)->get();

        if ($rows->isEmpty()) return round((float) $item->area_m2, 4);

        $sisa = 0.0;
        foreach ($rows as $r) {
            $sisa += max(0, (float) $r->gross_after_rounding - (float) $r->issued_quantity);
        }
        return round($sisa, 4);
    }
    public function openReadyShip(int $orderId): void
    {
        $o = Order::find($orderId);
        if (!$o) return;
        $this->readyOrderId = $orderId;
        $this->readyMethod = ($o->shipping_method === 'pickup') ? 'pickup' : 'kirim';
        $this->readySchedule = '';
        $this->readyNote = '';
        $this->resetErrorBag(['readyMethod', 'readySchedule']);
    }

    public function closeReadyShip(): void
    {
        $this->readyOrderId = null; $this->readySchedule = ''; $this->readyNote = '';
        $this->resetErrorBag(['readyMethod', 'readySchedule']);
    }

    public function submitReadyShip(): void
    {
        $this->validate([
            'readyMethod' => 'required|in:kirim,pickup',
            'readySchedule' => 'nullable|string|max:100',
            'readyNote' => 'nullable|string|max:500',
        ], ['readyMethod.in' => 'Pilih metode kirim atau pickup.']);
        if ($this->readyMethod === 'pickup' && trim($this->readySchedule) === '') { $this->addError('readySchedule', 'Jadwal janji pickup wajib diisi.'); return; }
        $order = Order::where('status', 'shipping')->with('items')->find($this->readyOrderId);
        if (!$order) { $this->closeReadyShip(); return; }
        $D = \App\Support\Decimal::class;
        $svc = app(\App\Services\DeliveryService::class);
        $method = $this->readyMethod === 'kirim' ? 'regular' : 'pickup';
        $note = trim(($this->readyNote ?? '') . (trim($this->readySchedule) !== '' ? ' | Jadwal/antrian: ' . trim($this->readySchedule) : ''));
        $done = 0;
        try {
            DB::transaction(function () use ($order, $svc, $D, $method, $note, &$done) {
                $batches = \App\Models\ProductionBatch::whereIn('order_item_id', $order->items->pluck('id'))
                    ->whereNotIn('status', ['cancelled', 'delivered', 'selesai_parsial'])->orderBy('id')->lockForUpdate()->get();
                foreach ($batches as $bb) {
                    $already = $D::of(\App\Models\OrderDelivery::where('production_batch_id', $bb->id)->sum('delivered_quantity'));
                    $allow = $D::sub($D::of($bb->qc_passed_quantity), $already);
                    if (!$D::isPos($allow)) continue;
                    $svc->deliver($bb, $D::fmt($allow), $method, null, null, null, null, $note !== '' ? $note : null);
                    $done++;
                }
            });
        } catch (\Throwable $e) { session()->flash('queue_error', 'Konfirmasi kirim gagal: ' . $e->getMessage()); return; }
        $this->closeReadyShip();
        session()->flash('queue_success', 'Konfirmasi ' . $method . ' tercatat. ' . $done . ' batch dikirim. Pesanan selesai otomatis bila semua batch terkirim.');
    }
        public function openShipDecision(int $batchId): void
    {
        $b = \App\Models\ProductionBatch::find($batchId);
        if (!$b) return;
        $D = \App\Support\Decimal::class;
        $already = $D::of(\App\Models\OrderDelivery::where('production_batch_id', $b->id)->sum('delivered_quantity'));
        $this->shipBatchId = $b->id;
        $this->shipQty = $D::sub($b->qc_passed_quantity, $already);
        $this->shipReason = '';
        $this->resetErrorBag(['shipReason']);
    }

    public function closeShipDecision(): void
    {
        $this->shipBatchId = null;
        $this->shipReason = '';
        $this->resetErrorBag(['shipReason']);
    }

    public function submitShipDecision(): void
    {
        $this->validate(['shipReason' => 'required|string|min:5|max:500'], [
            'shipReason.required' => 'Kirim sebelum penuh adalah keputusan. Alasan wajib diisi.',
            'shipReason.min' => 'Alasan minimal 5 karakter.',
        ]);

        $b = \App\Models\ProductionBatch::find($this->shipBatchId);
        if (!$b) { $this->closeShipDecision(); return; }

        try {
            $res = app(\App\Services\DeliveryService::class)->deliver(
                $b, $this->shipQty, 'pickup', null, null, null, null, ($this->shipReason !== '' ? trim($this->shipReason) : null)
            );
        } catch (\Throwable $e) {
            session()->flash('queue_error', $e->getMessage());
            return;
        }

        $code = $res['delivery_code'] ?? '';
        $this->closeShipDecision();
        session()->flash('queue_success', 'Terkirim ' . $res['delivered'] . ' dengan kode ' . $code . '. Sisa tetap berjalan sebagai pengerjaan ulang.');
    }

    public function waitFull(int $batchId): void
    {
        $b = \App\Models\ProductionBatch::find($batchId);
        if (!$b) return;
        \App\Models\OrderHistory::create([
            'order_id' => $b->orderItem->order_id,
            'user_id' => auth()->id(),
            'actor_role' => (string) (auth()->user()->role ?? 'system'),
            'action' => 'qc_wait_full',
            'old_status' => $b->status, 'new_status' => $b->status,
            'notes' => 'Menunggu seluruh batch lolos QC sebelum dikirim (batch ' . ($b->batch_number ?: $b->id) . ').',
        ]);
        session()->flash('queue_success', 'Menunggu penuh. Kartu akan menyatu saat sisa lolos QC.');
    }

    /** Ambil bahan untuk siklus cetak ulang. Tahap pesanan TIDAK diubah. */
    public function confirmRework(int $batchId): void
    {
        $b = \App\Models\ProductionBatch::find($batchId);
        if (!$b) return;
        if ($b->status !== 'rework') {
            session()->flash('queue_error', 'Batch ini tidak sedang dalam cetak ulang.');
            return;
        }

        $D = \App\Support\Decimal::class;
        try {
            DB::transaction(function () use ($b, $D) {
                $batch = \App\Models\ProductionBatch::whereKey($b->id)->lockForUpdate()->firstOrFail();
                $eng = app(\App\Services\MrpEngine::class);
                $diambil = 0;

                foreach ($batch->requirements()->get() as $r) {
                    $need = $D::sub($r->gross_after_rounding, $r->issued_quantity);
                    if (!$D::isPos($need)) continue;
                    $eng->issueMaterial(
                        $batch, $r->material_id, $need, null, null,
                        'rework:' . $batch->id . ':' . $r->material_id . ':' . $batch->rework_cycle
                    );
                    $diambil++;
                }

                if ($diambil === 0) {
                    throw new \RuntimeException('Tidak ada sisa kebutuhan bahan untuk siklus ini.');
                }

                $batch->update([
                    'status' => 'in_progress',
                    'readiness_status' => \App\Models\ProductionBatch::READINESS_READY,
                    'started_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            session()->flash('queue_error', $e->getMessage());
            return;
        }

        session()->flash('queue_success', 'Bahan cetak ulang diambil. Batch ' . $b->batch_number . ' kembali dikerjakan.');
    }

    public function render()
    {
        // P0: otorisasi wajib di SETIAP request Livewire, bukan hanya mount().
        $role = (string) (auth()->user()->role ?? '');
        if (! in_array($role, ['owner', 'super_admin', 'produksi', 'production'], true)) {
            abort(403, 'Halaman ini hanya untuk tim produksi dan owner.');
        }

        $orders = Order::with(['user', 'items', 'incidents'])
            ->whereIn('status', self::QUEUE)
            ->get();

        $materialIds = [];
        $serviceIds = [];
        $sizeIds = [];
        foreach ($orders as $o) {
            foreach ($o->items as $it) {
                if ($it->material_id) $materialIds[] = (int) $it->material_id;
                if ($it->service_id)  $serviceIds[]  = (int) $it->service_id;
                if ($it->size_id)     $sizeIds[]     = (int) $it->size_id;
            }
        }

        $materials = Material::whereIn('id', array_unique($materialIds))->get()->keyBy('id');
        Material::primeStockCache(array_unique($materialIds));
        $services  = Service::whereIn('id', array_unique($serviceIds))->get()->keyBy('id');
        $sizes     = Size::whereIn('id', array_unique($sizeIds))->get()->keyBy('id');

        $approvedPrs = PurchaseRequest::whereIn('status', ['approved', 'partially_received'])
            ->get(['id', 'material_id', 'pr_number', 'requested_quantity', 'unit'])
            ->keyBy('material_id');

        $allItemIds = $orders->flatMap(fn ($o) => $o->items->pluck('id'))->all();
        $allBatches = \App\Models\ProductionBatch::whereIn('order_item_id', $allItemIds)->orderBy('id')->get();
        $batchesByItem = $allBatches->groupBy('order_item_id');
        $allBatchIds = $allBatches->pluck('id')->all();
        $reqsByBatch = \App\Models\BatchMaterialRequirement::whereIn('production_batch_id', $allBatchIds)->get()->groupBy('production_batch_id');
        $delivRows = \App\Models\OrderDelivery::whereIn('production_batch_id', $allBatchIds)->orderBy('delivered_at')->get();
        $delivByBatch = $delivRows->groupBy('production_batch_id');
        $delivSumByBatch = $delivByBatch->map(fn ($g) => (float) $g->sum('delivered_quantity'));
        $inspByBatch = \App\Models\QcInspection::whereIn('production_batch_id', $allBatchIds)->orderBy('cycle_number')->get()->groupBy('production_batch_id');
        $resvByBatch = \App\Models\MaterialReservation::whereIn('production_batch_id', $allBatchIds)->active()->get()->groupBy('production_batch_id');

        $rows = [];
        $stats = ['total' => 0, 'awaiting' => 0, 'processing' => 0, 'qc' => 0, 'shipping' => 0, 'blocked' => 0, 'incoming' => 0];

        foreach ($orders as $o) {
            $needByMaterial = [];
            $items = [];

            foreach ($o->items as $it) {
                $m = $materials[$it->material_id] ?? null;
                $s = $services[$it->service_id] ?? null;
                $z = $sizes[$it->size_id] ?? null;

                $need = $this->itemNeedFast($it, $batchesByItem, $reqsByBatch);
                if ($need <= 0 && $z) {
                    $need = round((float) ($z->area_m2 ?? 0) * max(1, (int) $it->quantity), 4);
                }

                $stock    = (float) ($m->stock ?? 0);
                $reserved = (float) ($m->stock_reserved ?? 0);
                $net      = $m ? (float) $m->n : 0.0;   // N = U - R, bukan S - R

                if ($m) {
                    $mid = (int) $m->id;
                    $needByMaterial[$mid] = ($needByMaterial[$mid] ?? 0) + $need;
                }

                $items[] = [
                    'material_id' => (int) ($it->material_id ?? 0),
                    'service'     => (string) ($s->name ?? 'Layanan dihapus'),
                    'material'    => (string) ($m->name ?? 'Bahan dihapus'),
                    'unit'        => (string) ($m->unit ?? 'm²'),
                    'size'        => (string) ($z->name ?? '-'),
                    'quantity'    => (int) ($it->quantity ?? 1),
                    'need'        => $need,
                    'stock'       => $stock,
                    'reserved'    => $reserved,
                    'net'         => $net,
                    'sla_name'    => (string) ($it->duration_name ?? 'Normal'),
                    'sla_days'    => (int) ($it->duration_days ?? 0),
                    'sla_mult'    => (float) ($it->duration_multiplier ?? 1),
                    'notes'       => (string) ($it->notes ?? ''),
                ];
            }

            // Reservasi milik pesanan ini boleh dipakai (UC-15: Q <= N + Rb)
            $rbByMaterial = [];
            foreach ($o->items as $it2) {
                foreach (($batchesByItem[$it2->id] ?? collect()) as $b2) {
                    foreach (($resvByBatch[$b2->id] ?? collect()) as $res) {
                        $rbByMaterial[$res->material_id] = ($rbByMaterial[$res->material_id] ?? 0) + (float) $res->reserved_quantity;
                    }
                }
            }

            $blocked = false;
            foreach ($needByMaterial as $mid => $qty) {
                $m = $materials[$mid] ?? null;
                $free = $m ? (float) $m->n : 0.0;
                $limit = $free + ($rbByMaterial[$mid] ?? 0);
                if ($qty > $limit + 0.0001) { $blocked = true; break; }
            }

            $incomingRows = [];
            foreach ($items as $i => $row) {
                $items[$i]['short'] = $row['need'] > ($row['net'] + ($rbByMaterial[$row['material_id']] ?? 0)) + 0.0001;
                $items[$i]['ratio'] = $row['need'] > 0 ? min(100, (int) round(max(0, $row['net']) / $row['need'] * 100)) : 100;

                $apr = $approvedPrs[$row['material_id']] ?? null;
                $items[$i]['pr_id'] = $apr?->id;
                $items[$i]['pr_number'] = $apr?->pr_number;

                if ($apr && $items[$i]['short']) {
                    $incomingRows[] = [
                        'pr_id'    => $apr->id,
                        'number'   => (string) $apr->pr_number,
                        'material' => $row['material'],
                        'qty'      => (float) $apr->requested_quantity,
                        'unit'     => (string) ($apr->unit ?: $row['unit']),
                    ];
                }
            }
            
            $qcCards = [];
            $batches = collect();
            foreach ($o->items as $itR) {
                foreach (($batchesByItem[$itR->id] ?? collect()) as $bR) {
                    if (!in_array($bR->status, ['cancelled', 'delivered', 'selesai_parsial'], true)) $batches->push($bR);
                }
            }
            foreach ($batches as $b) {
                $passed  = (float) $b->qc_passed_quantity;
                $pending = (float) $b->qc_defect_pending;
                if ($passed <= 0 && $pending <= 0) continue;

                $already   = (float) ($delivSumByBatch[$b->id] ?? 0);
                $siapKirim = round($passed - $already, 4);
                $insp = $inspByBatch[$b->id] ?? collect();
                $base = $o->invoice_number . '-' . ($b->batch_number ?: ('B' . $b->id));

                $cards = [];
                if ($siapKirim > 0) {
                    $cum = 0.0; $tag = max(1, (int) $b->rework_cycle);
                    foreach ($insp as $ins) { $cum += (float) $ins->passed_quantity; if ($cum > $already + 0.0001) { $tag = (int) $ins->cycle_number; break; } }
                    $cards[] = ['kind' => 'pass', 'batch_id' => (int) $b->id, 'code' => 'KRM-' . $base . '-QC' . $tag,
                                'qty' => $siapKirim, 'cycle' => $tag];
                }
                if ($pending > 0) {
                    $sisaAmbil = 0.0;
                    foreach (($reqsByBatch[$b->id] ?? collect()) as $rq) {
                        $sisaAmbil += max(0, (float) $rq->gross_after_rounding - (float) $rq->issued_quantity);
                    }
                    $nc = (int) $b->rework_cycle + 1;
                    $cards[] = [
                        'kind'     => $sisaAmbil > 0.0001 ? 'rework' : 'printing',
                        'batch_id' => (int) $b->id,
                        'code'     => 'KRM-' . $base . '-QC' . $nc,
                        'qty'      => round($pending, 4),
                        'cycle'    => $nc,
                        'status'   => (string) $b->status,
                    ];
                }
                if (empty($cards)) continue;

                $merged = '';
                if (count($cards) === 1 && $cards[0]['kind'] === 'pass' && $insp->count() > 1) {
                    $parts = $insp->map(fn ($i) => 'siklus ' . $i->cycle_number . ' (' . rtrim(rtrim(number_format((float) $i->passed_quantity, 4, '.', ''), '0'), '.') . ')')->implode(' dan ');
                    $merged = 'Kartu menyatu: lulus pada ' . $parts . '.';
                }

                $qcCards[] = ['batch_number' => (string) ($b->batch_number ?: ('B' . $b->id)),
                              'split' => count($cards) > 1, 'cards' => $cards, 'merged_note' => $merged];
            }

            $allB = collect();
            foreach ($o->items as $it4) {
                foreach (($batchesByItem[$it4->id] ?? collect()) as $b4) {
                    if ($b4->status !== 'cancelled') $allB->push($b4);
                }
            }
            $batchTotal = (float) $allB->sum('quantity');
            $dlv = collect();
            foreach ($allB as $b5) { foreach (($delivByBatch[$b5->id] ?? collect()) as $d5) $dlv->push($d5); }
            $dlv = $dlv->sortBy('delivered_at')->values();
            $kirimTotal = (float) $dlv->sum('delivered_quantity');
            $kirimStrip = $dlv->map(fn ($d) => [
                'kode'   => $d->delivery_code ?: ('#' . $d->id),
                'qty'    => (float) $d->delivered_quantity,
                'siklus' => (int) ($d->qc_cycle_tag ?? 0),
                'tgl'    => optional($d->delivered_at)->format('d M Y H:i'),
            ])->all();

            $deadline = $o->deadline_date;
            $daysLeft = $deadline
                ? (int) round(now()->startOfDay()->diffInDays($deadline->copy()->startOfDay(), false))
                : null;

            $stageKey = $o->status === 'paid' ? 'awaiting' : $o->status;
            $stages = [$stageKey];
            // Satu stage utama: paid -> awaiting; ada QC -> qc; semua terkirim -> shipping; else processing
            if (isset($allB) && $allB->isNotEmpty()) {
                $hasQc = false; $hasActive = false; $allDone = true;
                foreach ($allB as $bb) {
                    if ((float) $bb->qc_passed_quantity > 0 || (float) $bb->qc_defect_pending > 0) $hasQc = true;
                    if (in_array($bb->status, ['pending', 'waiting_material', 'in_progress', 'in_production', 'rework'], true)) $hasActive = true;
                    if (!in_array($bb->status, ['delivered', 'selesai_parsial', 'cancelled'], true)) $allDone = false;
                }
                if ($o->status === 'paid') $stageKey = 'awaiting';
                elseif ($o->status === 'qc') $stageKey = 'qc';
                elseif ($o->status === 'shipping' || $o->status === 'completed') $stageKey = 'shipping';
                elseif ($o->status === 'processing') $stageKey = ($hasQc && !$hasActive) ? 'qc' : 'processing';
                else $stageKey = $o->status;
                $stages = [$stageKey];
            }

            $stats['total']++;
            foreach ($stages as $sk) { $stats[$sk] = ($stats[$sk] ?? 0) + 1; }
            $stats['incoming'] += count($incomingRows);
            if ($o->status === 'paid' && $blocked) $stats['blocked']++;

            $rows[] = [
                'id'             => $o->id,
                'invoice'        => (string) $o->invoice_number,
                'status'         => (string) $o->status,
                'stage'          => $stageKey,
                'stages'         => $stages,
                'priority'       => (string) ($o->priority ?? 'normal'),
                'customer'       => (string) ($o->user->name ?? 'User dihapus'),
                'phone'          => (string) ($o->user->phone ?? ''),
                'user'           => $o->user,
                'created'        => $o->created_at?->format('d M Y, H:i'),
                'deadline'       => $deadline?->format('d M Y'),
                'days_left'      => $daysLeft,
                'blocked'        => $blocked,
                'items'          => $items,
                'incidents'      => $o->incidents ? $o->incidents->count() : 0,
                'incoming'       => $incomingRows,
                'incoming_count' => count($incomingRows),
                'shipping'       => (string) ($o->shipping_method ?? 'pickup'),
                'sort_dead'      => $deadline?->timestamp ?? PHP_INT_MAX,
                'sort_new'       => $o->created_at?->timestamp ?? 0,
                'qc_cards'       => $qcCards,
                'kirim_strip'    => $kirimStrip,
                'kirim_total'    => $kirimTotal,
                'batch_total'    => $batchTotal,
            ];
        }

                // Kartu cabang: satu per batch yang sedang dikerjakan ulang.
        $branchRows = [];
        foreach ($rows as $ri => $r) {
            if (($r['stage'] ?? '') !== 'qc') continue;
            $oo = $orders->firstWhere('id', $r['id']);
            if (!$oo) continue;

            $cabang = [];
            foreach ($oo->items as $itC) {
                foreach (($batchesByItem[$itC->id] ?? collect()) as $bc) {
                    if ($bc->status === 'cancelled') continue;
                    $pend = (float) $bc->qc_defect_pending;
                    if ($pend <= 0) continue;

                    $sisaAmbil = 0.0; $bahanKurang = [];
                    foreach (($reqsByBatch[$bc->id] ?? collect()) as $rq) {
                        $k = max(0, (float) $rq->gross_after_rounding - (float) $rq->issued_quantity);
                        $sisaAmbil += $k;
                        if ($k > 0.0001) {
                            $mm = $materials[$rq->material_id] ?? null;
                            $bahanKurang[] = ($mm->name ?? ('Bahan #' . $rq->material_id)) . ' · '
                                . rtrim(rtrim(number_format($k, 4, '.', ''), '0'), '.') . ' ' . ($mm->unit ?? '');
                        }
                    }

                    $nc  = (int) $bc->rework_cycle + 1;
                    $bn  = (string) ($bc->batch_number ?: ('B' . $bc->id));
                    $br  = $r;
                    $br['kind']         = 'rework';
                    $br['stage'] = 'processing';
                    $br['stage'] = 'processing';
                    $br['stages']       = ['processing'];
                    $br['batch_id']     = (int) $bc->id;
                    $br['batch_number'] = $bn;
                    $br['short_code']   = $bn . ' · QC' . $nc;
                    $br['code']         = 'KRM-' . $r['invoice'] . '-' . $bn . '-QC' . $nc;
                    $br['cycle']        = (int) $bc->rework_cycle;
                    $br['next_cycle']   = $nc;
                    $br['qty']          = round($pend, 4);
                    $br['butuh_bahan']  = $sisaAmbil > 0.0001;
                    $br['bahan_kurang'] = $bahanKurang;
                    $br['qc_cards']     = [];
                    $br['kirim_strip']  = [];
                    $br['kirim_total']  = 0;
                    $br['cabang']       = [];
                    $branchRows[] = $br;

                    $cabang[] = ['short_code' => $br['short_code'], 'qty' => $br['qty'], 'butuh_bahan' => $br['butuh_bahan']];
                }
            }

            if (!empty($cabang)) {
                $kept = [];
                foreach ($r['qc_cards'] as $g) {
                    $po = array_values(array_filter($g['cards'], fn ($c) => $c['kind'] === 'pass'));
                    if (empty($po)) continue;
                    $g['cards'] = $po;
                    $g['split'] = true;
                    $kept[] = $g;
                }
                $rows[$ri]['qc_cards'] = $kept;
                $rows[$ri]['cabang']   = $cabang;
            }
        }
        $rows = array_merge($rows, $branchRows);
        $stats['processing'] = ($stats['processing'] ?? 0) + count($branchRows);

        $term = mb_strtolower(trim($this->search));
        // QC-MERGE: cabang qc_pending/selesai menyatu ke induk QC, tidak mandiri di Sedang Dicetak
        $__mergeMap = collect($batchesByItem ?? [])->flatten(1)->keyBy('id');
        $rows = array_values(array_filter($rows, function ($r) use ($__mergeMap) {
            if (($r['kind'] ?? 'order') !== 'rework') return true;
            $bb = $__mergeMap[$r['batch_id']] ?? null;
            $st = is_object($bb) ? ($bb->status ?? '') : ($bb['status'] ?? '');
            return in_array($st, ['rework', 'in_progress', 'waiting_material', 'pending'], true);
        }));
        $__live = [];
        foreach ($rows as $r) if (($r['kind'] ?? 'order') === 'rework') $__live[$r['id']][$r['short_code'] ?? ($r['batch_number'] ?? '')] = true;
        foreach ($rows as &$__r) {
            if (($__r['kind'] ?? 'order') !== 'order') continue;
            if (!empty($__r['cabang'])) {
                $__r['cabang'] = array_values(array_filter($__r['cabang'], function ($cb) use ($__r, $__live) {
                    $k = $cb['short_code'] ?? ($cb['batch_number'] ?? '');
                    return isset($__live[$__r['id']][$k]);
                }));
            }
            $__pend = 0.0;
            $__o = $orders->firstWhere('id', $__r['id']);
            if ($__o) foreach ($__o->items as $__it) foreach (($batchesByItem[$__it->id] ?? []) as $__b) {
                $__st = is_object($__b) ? ($__b->status ?? '') : ($__b['status'] ?? '');
                if ($__st === 'qc_pending') $__pend += (float) (is_object($__b) ? $__b->qc_defect_pending : ($__b['qc_defect_pending'] ?? 0));
            }
            $__r['menunggu_qc'] = $__pend;
        }
        unset($__r);
        // QC-PANEL: data panel induk sadar-keadaan
        $__liveState = [];
        foreach ($rows as $r) if (($r['kind'] ?? 'order') === 'rework') $__liveState[$r['short_code'] ?? ($r['batch_number'] ?? '')] = !empty($r['butuh_bahan']) ? 'perlu bahan' : 'sedang cetak';
        foreach ($rows as &$__r) {
            if (($__r['kind'] ?? 'order') !== 'order') continue;
            $__o = $orders->firstWhere('id', $__r['id']);
            $__pendList = [];
            if ($__o) foreach ($__o->items as $__it) foreach (($batchesByItem[$__it->id] ?? []) as $__b) {
                $__st = is_object($__b) ? ($__b->status ?? '') : ($__b['status'] ?? '');
                if ($__st === 'qc_pending') $__pendList[] = [
                    'code' => (string) (is_object($__b) ? $__b->batch_number : ($__b['batch_number'] ?? '')),
                    'qty' => (float) (is_object($__b) ? $__b->qc_defect_pending : ($__b['qc_defect_pending'] ?? 0)),
                    'cycle' => (int) (is_object($__b) ? $__b->rework_cycle : ($__b['rework_cycle'] ?? 0)) + 1,
                ];
            }
            $__r['qc_pending_list'] = $__pendList;
            $__hasActive = false; $__allPassed = true;
            if ($__o) foreach ($__o->items as $__it2) foreach (($batchesByItem[$__it2->id] ?? []) as $__b2) {
                $__st2 = is_object($__b2) ? ($__b2->status ?? '') : ($__b2['status'] ?? '');
                if (in_array($__st2, ['cancelled', 'delivered', 'selesai_parsial'], true)) continue;
                $__hasActive = true;
                $__q2 = (float) (is_object($__b2) ? $__b2->quantity : ($__b2['quantity'] ?? 0));
                $__p2 = (float) (is_object($__b2) ? $__b2->qc_passed_quantity : ($__b2['qc_passed_quantity'] ?? 0));
                $__d2 = (float) (is_object($__b2) ? $__b2->qc_defect_pending : ($__b2['qc_defect_pending'] ?? 0));
                if (($__q2 - $__p2) > 0 || $__d2 > 0) $__allPassed = false;
            }
            $__r['siap_lulus'] = $__hasActive && $__allPassed;
            if (!empty($__r['cabang'])) foreach ($__r['cabang'] as $__k => $__cb) $__r['cabang'][$__k]['state'] = $__liveState[$__cb['short_code'] ?? ''] ?? 'sedang cetak';
        }
        unset($__r);
        $__allRows = $rows; // snapshot sebelum saringan tab (untuk chip)
        $rows = array_values(array_filter($rows, function ($r) use ($term) {
            if ($this->stage === 'blocked' && !($r['blocked'] && $r['stage'] === 'awaiting')) return false;
            if ($this->stage !== 'all' && $this->stage !== 'blocked' && !in_array($this->stage, $r['stages'] ?? [$r['stage']], true)) return false;
            if ($term === '') return true;

            if (!empty($r['short_code']) && str_contains(mb_strtolower($r['short_code']), $term)) return true;
            if (!empty($r['code']) && str_contains(mb_strtolower($r['code']), $term)) return true;
            if (str_contains(mb_strtolower($r['invoice']), $term)) return true;
            if (str_contains(mb_strtolower($r['customer']), $term)) return true;
            if ($r['phone'] !== '' && str_contains(preg_replace('/\D+/', '', $r['phone']), preg_replace('/\D+/', '', $term))) return true;
            foreach ($r['items'] as $it) {
                if (str_contains(mb_strtolower($it['service']), $term)) return true;
                if (str_contains(mb_strtolower($it['material']), $term)) return true;
            }
            return false;
        }));

        usort($rows, function ($a, $b) {
            if ($this->sort === 'deadline') return $a['sort_dead'] <=> $b['sort_dead'];
            if ($this->sort === 'newest') return $b['sort_new'] <=> $a['sort_new'];

            $rank = fn($r) => $r['stage'] === 'awaiting' ? ($r['blocked'] ? 0 : 1) : ($r['stage'] === 'processing' ? 2 : ($r['stage'] === 'qc' ? 3 : 4));
            $ra = $rank($a); $rb = $rank($b);
            if ($ra !== $rb) return $ra <=> $rb;
            if ($a['sort_dead'] !== $b['sort_dead']) return $a['sort_dead'] <=> $b['sort_dead'];
            return $a['sort_new'] <=> $b['sort_new'];
        });

        // ===== KARTU CABANG: samakan bentuk data dengan kartu induk (tanpa query baru) =====
        $__pqOrders  = $orders->keyBy('id');
        $__pqBatches = collect($batchesByItem ?? [])->flatten(1)->keyBy('id');
        $__pqName = function ($map, $id) {
            $v = $map[$id] ?? null;
            return is_object($v) ? ($v->name ?? '-') : ($v ?: '-');
        };
        foreach ($rows as &$__r) {
            if (($__r['kind'] ?? 'order') !== 'rework') continue;
            $__o = $__pqOrders[$__r['id']] ?? null;
            $__b = $__pqBatches[$__r['batch_id']] ?? null;
            $__bItemId = is_object($__b) ? ($__b->order_item_id ?? null) : ($__b['order_item_id'] ?? null);
            $__it = ($__o && $__bItemId) ? $__o->items->firstWhere('id', $__bItemId) : null;
            $__bq = $__pqBatches[$__r['batch_id']] ?? null; $__stq = is_object($__bq) ? ($__bq->status ?? '') : ($__bq['status'] ?? ''); $__r['stage'] = $__r['stage'] ?? 'processing';
        $__r['rw_qc'] = ($__stq === 'qc_pending');
            // QC-AREA-OVERRIDE: luas kartu cabang selalu dari area_m2 item
            if (!empty($__r['items'])) { $__r['items'][0]['area'] = (float) ($__it->area_m2 ?? 0); }
            $__r['blocked']   = false;
            $__r['user']      = $__r['user']      ?? ($__o ? $__o->user : null);
            $__r['phone']     = $__r['phone']     ?? ($__o ? ($__o->customer_phone ?? ($__o->user ? $__o->user->phone : null)) : null);
            $__r['created']   = $__r['created']   ?? ($__o && $__o->created_at ? $__o->created_at->format('d M Y') : '-');
            $__r['shipping']  = $__r['shipping']  ?? ($__o ? ($__o->shipping_method ?? 'pickup') : 'pickup');
            $__r['priority']  = $__r['priority']  ?? ($__o ? ($__o->priority ?? 'normal') : 'normal');
            $__r['incidents'] = $__r['incidents'] ?? ($__o && $__o->incidents ? $__o->incidents->count() : 0);
            $__dlRaw = $__o ? ($__o->deadline ?? $__o->deadline_at ?? null) : null;
            $__r['deadline']  = $__r['deadline'] ?? ($__dlRaw ? \Illuminate\Support\Carbon::parse($__dlRaw)->format('d M Y') : null);
            $__r['days_left'] = $__r['days_left'] ?? ($__dlRaw ? (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($__dlRaw)->startOfDay(), false) : null);
            if (empty($__r['items'])) {
                $__r['items'] = [[
                    'service'  => $__pqName($services, $__it->service_id ?? 0),
                    'material' => $__pqName($materials, $__it->material_id ?? 0),
                    'size'     => $__pqName($sizes,  $__it->size_id ?? 0),
                    'quantity' => (float) $__r['qty'],
                    'area' => (float) ($__it->area_m2 ?? 0),
                ]];
            }
        }
        unset($__r);
        // STATS-SYNC-LAST: chip dari SELURUH baris aktif (sebelum saringan tab), multi-tahap
        if (isset($stats) && is_array($stats)) {
            $__src = $__allRows ?? $rows;
            foreach (['awaiting', 'processing', 'qc', 'shipping', 'blocked'] as $__sk) {
                $stats[$__sk] = count(array_filter($__src, function ($r) use ($__sk) {
                    $st = $r['stages'] ?? [($r['stage'] ?? '')];
                    if ($__sk === 'blocked') return !empty($r['blocked']) && in_array('awaiting', $st, true);
                    return in_array($__sk, $st, true);
                }));
            }
            $stats['total'] = count($__src);
            $stats['all'] = count($__src);
        }
        return view('livewire.admin.production-queue', [
            'queue'     => $rows,
            'stats'     => $stats,
            'reasons'   => $this->reasons(),
            'hasFilter' => trim($this->search) !== '' || $this->stage !== 'all',
        ]);
    }

    

    /** Sisa kebutuhan bahan dari peta yang sudah dimuat. Tanpa query. */
    private function itemNeedFast($item, $batchesByItem, $reqsByBatch): float
    {
        $sisa = 0.0; $ada = false;
        foreach (($batchesByItem[$item->id] ?? collect()) as $b) {
            if ($b->status === 'cancelled') continue;
            foreach (($reqsByBatch[$b->id] ?? collect()) as $r) {
                if ((int) $r->material_id !== (int) $item->material_id) continue;
                $ada = true;
                $sisa += max(0, (float) $r->gross_after_rounding - (float) $r->issued_quantity);
            }
        }
        return $ada ? round($sisa, 4) : round((float) $item->area_m2, 4);
    }
}
