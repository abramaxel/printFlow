<?php
namespace App\Livewire;

use Livewire\Component;
use App\Models\{Order, SpkScan};
use Illuminate\Support\Facades\{DB, Schema};
use Carbon\Carbon;

class SpkWorkCard extends Component
{
    /** Selaras dengan ProductionQueue::mount(). */
    public const ROLES = ['owner','super_admin','produksi','production'];

    public int $orderId = 0;
    public ?int $batchId = null;

    public bool $showIncident = false;
    public string $incidentReason = 'mesin';
    public string $incidentNote = '';

    public bool $showHandover = false;
    public string $handoverNote = '';

    public function mount($orderId): void
    {
        abort_unless(in_array((string) (auth()->user()->role ?? ''), self::ROLES, true), 403,
            'Kartu kerja hanya untuk tim produksi dan Owner.');
        $this->orderId = (int) $orderId;
    }

    private function guard(): bool
    {
        return in_array((string) (auth()->user()->role ?? ''), self::ROLES, true);
    }

    private function device(): string
    {
        return preg_match('/Mobile|Android|iPhone|iPad/i', (string) request()->userAgent()) ? 'mobile' : 'desktop';
    }

    private function batch()
    {
        return $this->batchId ? DB::table('production_batches')->where('id',$this->batchId)->first() : null;
    }

    private function log(string $action, ?string $note = null): void
    {
        $o = Order::find($this->orderId);
        $b = $this->batch();
        SpkScan::create([
            'order_id' => $this->orderId, 'user_id' => auth()->id(),
            'actor_role' => auth()->user()->role ?? null,
            'spk_number' => $o?->spk_number,
            'production_batch_id' => $b?->id, 'qc_cycle' => $b?->rework_cycle ?? null,
            'action' => $action, 'note' => $note ? mb_substr($note,0,500) : null,
            'ip' => request()->ip(), 'device' => $this->device(),
            'user_agent' => mb_substr((string) request()->userAgent(),0,255),
        ]);
    }

    private function openSession()
    {
        $q = SpkScan::where('order_id',$this->orderId)->where('action','start');
        if ($this->batchId) $q->where('production_batch_id',$this->batchId);
        $start = $q->latest('id')->first();
        if (!$start) return null;
        $close = SpkScan::where('order_id',$this->orderId)->whereIn('action',['finish','handover']);
        if ($this->batchId) $close->where('production_batch_id',$this->batchId);
        $close = $close->latest('id')->first();
        return ($close && $close->created_at->greaterThan($start->created_at)) ? null : $start;
    }

    public function start(): void
    {
        if (!$this->guard()) return;
        if ($s = $this->openSession()) {
            session()->flash('sw_error','Sesi sudah dipegang '.($s->user->name ?? 'staf lain').' sejak '.$s->created_at->format('H:i').'. Gunakan Serah terima.');
            return;
        }
        $this->log('start');
        session()->flash('sw_ok','Absen mulai tercatat. Ini jejak waktu, bukan aksi produksi.');
    }

    public function finish(): void
    {
        $s = $this->openSession();
        if (!$s) { session()->flash('sw_error','Belum ada absen mulai pada batch ini.'); return; }
        $isOwner = in_array((string) (auth()->user()->role ?? ''), ['owner','super_admin'], true);
        if ((int) $s->user_id !== (int) auth()->id() && !$isOwner) {
            session()->flash('sw_error','Hanya pemegang sesi atau Owner yang dapat menutup sesi.'); return;
        }
        $mins = (int) $s->created_at->diffInMinutes(now());
        $this->log('finish','Durasi '.$mins.' menit');
        session()->flash('sw_ok','Absen selesai tercatat. Durasi '.$mins.' menit.');
    }

    public function openHandover(): void  { $this->showHandover = true; $this->handoverNote = ''; }
    public function closeHandover(): void { $this->showHandover = false; }

    public function submitHandover(): void
    {
        if (!$this->guard()) return;
        $this->validate(['handoverNote' => 'required|string|min:5|max:500'], [
            'handoverNote.required' => 'Alasan serah terima wajib diisi (min. 5 karakter).',
            'handoverNote.min'      => 'Alasan serah terima wajib diisi (min. 5 karakter).',
        ]);
        $s = $this->openSession();
        if (!$s) { $this->closeHandover(); session()->flash('sw_error','Tidak ada sesi berjalan.'); return; }
        if ((int) $s->user_id === (int) auth()->id()) { $this->closeHandover(); session()->flash('sw_error','Anda sudah memegang sesi ini.'); return; }
        $from = $s->user->name ?? 'staf sebelumnya';
        $mins = (int) $s->created_at->diffInMinutes(now());
        $this->log('handover','Dari '.$from.' ('.$mins.' menit) ke '.(auth()->user()->name ?? 'saya').': '.$this->handoverNote);
        $this->log('start','Lanjutan serah terima dari '.$from);
        $this->closeHandover();
        session()->flash('sw_ok','Serah terima tercatat. Sesi kini atas nama Anda.');
    }

    public function openIncident(): void  { $this->showIncident = true; $this->incidentNote = ''; }
    public function closeIncident(): void { $this->showIncident = false; }

    public function submitIncident(): void
    {
        if (!$this->guard()) return;
        $this->validate(['incidentNote' => 'required|string|min:5|max:500'], [
            'incidentNote.required' => 'Ceritakan kendalanya minimal 5 karakter.',
            'incidentNote.min'      => 'Ceritakan kendalanya minimal 5 karakter.',
        ]);
        $o = Order::find($this->orderId);
        if (!$o) return;
        if (Schema::hasTable('production_incidents')) {
            $cols = Schema::getColumnListing('production_incidents');
            $map = [
                'order_id'=>$o->id,'production_batch_id'=>$this->batchId,
                'user_id'=>auth()->id(),'reported_by'=>auth()->id(),
                'reason'=>$this->incidentReason,'reason_code'=>$this->incidentReason,
                'note'=>$this->incidentNote,'notes'=>$this->incidentNote,'description'=>$this->incidentNote,
                'status'=>'open','created_at'=>now(),'updated_at'=>now(),
            ];
            $row = [];
            foreach ($map as $k=>$v) if (in_array($k,$cols,true) && !is_null($v)) $row[$k]=$v;
            if (isset($row['order_id'])) DB::table('production_incidents')->insert($row);
        }
        $this->log('incident','['.$this->incidentReason.'] '.$this->incidentNote);
        $this->closeIncident();
        session()->flash('sw_ok','Kendala tercatat pada jejak pesanan.');
    }

    public function render()
    {
        $o = Order::with(['items','user','assignedTo'])->findOrFail($this->orderId);
        $num = fn ($v) => rtrim(rtrim(number_format((float) $v,4,'.',''), '0'), '.') ?: '0';

        $itemIds  = $o->items->pluck('id')->all();
        $batches  = $itemIds ? DB::table('production_batches')->whereIn('order_item_id',$itemIds)->where('status','!=','cancelled')->orderBy('id')->get() : collect();
        if (!$this->batchId && $batches->isNotEmpty()) $this->batchId = (int) $batches->first()->id;
        $batchIds = $batches->pluck('id')->all();
        $issues   = $batchIds ? DB::table('batch_material_issues')->whereIn('production_batch_id',$batchIds)->get() : collect();

        $names = [];
        $nameOf = function ($id) use (&$names) {
            if (!$id) return null;
            if (!array_key_exists($id,$names)) $names[$id] = DB::table('users')->where('id',$id)->value('name');
            return $names[$id];
        };
        $chain = [['label'=>'Konfirmasi bahan','who'=>$o->assignedTo->name ?? '—','at'=>$o->assigned_at ? Carbon::parse($o->assigned_at)->format('d/m H:i') : '—']];
        foreach ($issues->groupBy('issued_by') as $uid=>$g)
            $chain[] = ['label'=>'Ambil bahan ('.$num($g->sum('quantity')).')','who'=>$nameOf($uid) ?? 'Sistem','at'=>Carbon::parse($g->max('issued_at') ?? $g->max('created_at'))->format('d/m H:i')];
        if (Schema::hasTable('qc_inspections') && $batchIds && in_array('inspected_by', Schema::getColumnListing('qc_inspections'), true)) {
            foreach (DB::table('qc_inspections')->whereIn('production_batch_id',$batchIds)->orderBy('id')->get() as $q)
                $chain[] = ['label'=>'QC siklus '.($q->cycle_number ?? $q->rework_cycle ?? '?').' · lulus '.$num($q->passed_quantity ?? 0).' cacat '.$num($q->defect_quantity ?? 0),
                            'who'=>$nameOf($q->inspected_by) ?? 'Sistem','at'=>Carbon::parse($q->created_at)->format('d/m H:i')];
        }

        $deadline = $o->deadline_date ?: $batches->pluck('needed_by_date')->filter()->sort()->first();
        $daysLeft = $deadline ? (int) now()->startOfDay()->diffInDays(Carbon::parse($deadline)->startOfDay(), false) : null;
        $session  = $this->openSession();

        $events = SpkScan::with('user')->where('order_id',$o->id)->latest('id')->limit(10)->get()
            ->map(fn ($e) => ['action'=>$e->action,'who'=>$e->user->name ?? 'Sistem','at'=>$e->created_at->format('d/m H:i'),'note'=>$e->note,'device'=>$e->device])->all();

        $stage = match ((string) $o->status) {
            'waiting_invoice','unpaid'=>['Belum dibayar','wait'], 'paid'=>['Siap produksi','ready'],
            'processing'=>['Sedang dicetak','run'], 'qc'=>['Quality Control','qc'],
            'shipping'=>['Siap diserahkan','ship'], 'completed'=>['Selesai','done'],
            'cancelled'=>['Dibatalkan','off'], default=>[(string)$o->status,'wait'],
        };

        return view('livewire.spk-work-card', [
            'o'=>$o,'stage'=>$stage,'chain'=>$chain,
            'batchList'=>$batches->map(fn ($b)=>['id'=>(int)$b->id,'code'=>$b->batch_number,'status'=>$b->status,'cycle'=>(int)($b->rework_cycle ?? 0),'qty'=>$num($b->quantity)])->all(),
            'deadline'=>$deadline ? Carbon::parse($deadline)->format('d M Y') : null,'daysLeft'=>$daysLeft,
            'session'=>$session ? ['who'=>$session->user->name ?? 'staf','mine'=>(int)$session->user_id === (int) auth()->id(),'since'=>$session->created_at->format('H:i'),'mins'=>(int)$session->created_at->diffInMinutes(now())] : null,
            'events'=>$events,'issuedAt'=>$o->assigned_at ? Carbon::parse($o->assigned_at)->format('d/m/Y H:i') : '—',
            'issuer'=>$o->assignedTo->name ?? '—','prints'=>(int)($o->spk_print_count ?? 0),
            'processUrl'=>\Route::has('admin.production') ? route('admin.production', ['stage'=>match((string) $o->status) {'paid'=>'awaiting','processing'=>'processing','qc'=>'qc','shipping'=>'shipping',default=>'all'}, 'q'=>$o->invoice_number]) : null,
            'queueUrl'=>\Route::has('admin.production') ? route('admin.production') : null,
            'pdfUrl'=>\Route::has('admin.spk') ? route('admin.spk',$o->id) : null,
            'totalQty'=>(int) $o->items->sum('quantity'),
        ])->layout('spk.scan', ['order'=>$o]);
    }
}
