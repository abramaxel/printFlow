<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Services\ProductionScheduler;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Jadwal & Estimasi Produksi')]
class ProductionEta extends Component
{
    public ?int $etaId = null;
    public string $etaDays = '';
    public string $etaNote = '';
    public bool $etaAgree = false;

    public ?int $prioId = null;
    public array $preview = [];
    public array $agreed = [];
    public string $prioNote = '';

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin', 'admin', 'cs', 'produksi', 'production'], true)) {
            abort(403, 'Jadwal & estimasi produksi hanya untuk CS, Admin Produksi, dan Owner.');
        }
    }

    private function svc(): ProductionScheduler
    {
        return app(ProductionScheduler::class);
    }

    public function openEta(int $id): void
    {
        $o = Order::whereIn('status', ProductionScheduler::QUEUE_STATUSES)->find($id);
        if (!$o) return;
        $this->etaId = $o->id;
        $this->etaDays = (string) $o->estimated_work_days;
        $this->etaNote = '';
        $this->etaAgree = false;
    }

    public function saveEta(): void
    {
        $this->validate([
            'etaDays' => 'required|numeric|min:0.5|max:60',
            'etaNote' => 'required|string|min:5|max:500',
        ]);
        $o = Order::findOrFail($this->etaId);
        $this->svc()->updateEstimate($o, (float) $this->etaDays, $this->etaNote, auth()->id());
        if ($this->etaAgree) $this->svc()->agreeDeadline($o, $this->etaNote, auth()->id());
        $this->etaId = null;
        session()->flash('sch_success', 'Estimasi diperbarui & antrian dihitung ulang.');
    }

    public function openPriority(int $id): void
    {
        $o = Order::whereIn('status', ProductionScheduler::QUEUE_STATUSES)->find($id);
        if (!$o) return;
        $this->prioId = $o->id;
        $this->preview = $this->svc()->previewPriority($o);
        $this->agreed = [];
        $this->prioNote = '';
    }

    public function confirmPriority(): void
    {
        $this->validate(['prioNote' => 'required|string|min:5|max:500']);
        $o = Order::findOrFail($this->prioId);
        $this->svc()->applyPriority($o, array_map('intval', array_keys(array_filter($this->agreed))), $this->prioNote, auth()->id());
        $this->prioId = null;
        session()->flash('sch_success', 'Order didahulukan. Pesanan tersalip di-hold sesuai kesepakatan.');
    }

    public function releaseHold(int $id): void
    {
        $o = Order::find($id);
        if ($o && $o->is_on_hold) {
            $this->svc()->releaseHold($o, auth()->id());
            session()->flash('sch_success', 'Hold dilepas. Antrian dihitung ulang.');
        }
    }

    public function render()
    {
        $rows = [];
        foreach ($this->svc()->simulate() as $r) {
            $o = $r['order'];
            $deadline = $o->deadline ? \Carbon\Carbon::parse($o->deadline) : null;
            $rows[] = [
                'id' => $o->id, 'invoice' => $o->invoice_number,
                'customer' => $o->user->name ?? '-', 'status' => $o->status,
                'priority' => (bool) $o->is_priority, 'hold' => (bool) $o->is_on_hold,
                'hold_reason' => $o->hold_reason, 'days' => (float) $o->estimated_work_days,
                'position' => $r['position'], 'eta' => $r['eta']->toDateString(),
                'deadline' => $deadline?->toDateString(),
                'late' => $deadline ? $r['eta']->gt($deadline) : false,
            ];
        }
        return view('livewire.admin.production-eta', [
            'rows' => $rows,
            'stats' => [
                'active' => count($rows),
                'hold' => collect($rows)->where('hold', true)->count(),
                'priority' => collect($rows)->where('priority', true)->count(),
                'days' => (int) ceil(collect($rows)->sum('days')),
            ],
        ]);
    }
}