<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProductionScheduler
{
    public const QUEUE_STATUSES = ['paid', 'processing'];

    private function workdays(): array
    {
        return config('printflow.eta_workdays', [1, 2, 3, 4, 5, 6]);
    }

    private function addWorkdays(Carbon $from, int $days): Carbon
    {
        $d = $from->copy();
        $wd = $this->workdays();
        for ($i = 0; $i < max(1, $days); $i++) {
            do { $d->addDay(); } while (!in_array($d->dayOfWeek, $wd, true));
        }
        return $d;
    }

    private function nextWorkday(Carbon $from): Carbon
    {
        $d = $from->copy();
        $wd = $this->workdays();
        while (!in_array($d->dayOfWeek, $wd, true)) $d->addDay();
        return $d;
    }

    private function remainingDays(Order $o): float
    {
        $est = (float) ($o->estimated_work_days ?? 3);
        if ($o->status === 'processing' && $o->production_started_at) {
            $elapsed = Carbon::parse($o->production_started_at)->startOfDay()
                ->diffInDays(now()->startOfDay());
            return max(0.5, $est - $elapsed);
        }
        return max(0.5, $est);
    }

    /** Antrian aktif: prioritas dulu, hold di belakang, lalu FIFO. */
    private function activeQueue(?int $forcePriorityId = null)
    {
        return Order::whereIn('status', self::QUEUE_STATUSES)
            ->with('user:id,name')->get()
            ->sort(function ($a, $b) use ($forcePriorityId) {
                $pa = $forcePriorityId === $a->id ? 1 : (int) ($a->is_priority ?? false);
                $pb = $forcePriorityId === $b->id ? 1 : (int) ($b->is_priority ?? false);
                if ($pa !== $pb) return $pb <=> $pa;
                $ha = (int) ($a->is_on_hold ?? false);
                $hb = (int) ($b->is_on_hold ?? false);
                if ($ha !== $hb) return $ha <=> $hb;
                return [$a->created_at, $a->id] <=> [$b->created_at, $b->id];
            })->values();
    }

    /** Simulasi ETA seluruh antrian (serial 1 lane, sesuai batasan skripsi). */
    public function simulate(?int $forcePriorityId = null): array
    {
        $rows = [];
        $pos = 1;
        foreach ($this->activeQueue($forcePriorityId) as $o) {
            $start = ($o->status === 'processing' && $o->production_started_at)
                ? Carbon::parse($o->production_started_at)->startOfDay()
                : $this->nextWorkday(now()->startOfDay());
            $est = (int) ceil((float) ($o->estimated_work_days ?? 3));
            $eta = $est > 0 ? $this->addWorkdays($start, $est) : $start->copy();
            $rows[] = ['order' => $o, 'position' => $pos++, 'remaining' => (float) ($o->estimated_work_days ?? 3), 'eta' => $eta];
        }
        return $rows;
    }


    public function queueLoad(): array
    {
        $sim = $this->simulate();
        $count = count($sim);
        $lanes = max(1, (int) config('printflow.parallel_lanes', 3));
        $free = ($count < $lanes || !$count)
            ? $this->nextWorkday(now()->startOfDay())
            : collect($sim)->min('eta');
        return ['count' => $count, 'lanes' => $lanes, 'days' => $count, 'next_free' => $free->toDateString(), 'parallel' => true];
    }


    /** Tulis ETA + posisi ke DB; auto-lepas hold bila tidak ada order prioritas aktif. */
    public function recalculateQueue(): void
    {
        DB::transaction(function () {
            $sim = $this->simulate();
            $hasPriority = collect($sim)->contains(fn ($r) => (bool) $r['order']->is_priority);
            foreach ($sim as $r) {
                $o = $r['order'];
                $o->forceFill([
                    'estimated_finish_at' => $r['eta']->toDateString(),
                    'queue_position' => $r['position'],
                ])->save();
                if (!$hasPriority && $o->is_on_hold) {
                    $this->setHold($o, false, 'Auto: order prioritas selesai, antrian kembali normal.', null);
                }
            }
        });
    }

    /** Preview dampak "didahulukan" sebelum CS konfirmasi kesepakatan. */
    public function previewPriority(Order $order): array
    {
        $base = collect($this->simulate())->keyBy(fn ($r) => $r['order']->id);
        $forced = collect($this->simulate($order->id))->keyBy(fn ($r) => $r['order']->id);
        if (!isset($forced[$order->id])) return ['target_eta' => null, 'affected' => []];

        $affected = [];
        foreach ($forced as $id => $r) {
            if ($id === $order->id) continue;
            $old = $base[$id]['eta'] ?? null;
            if (!$old || !$r['eta']->gt($old)) continue;
            $o = $r['order'];
            $deadline = $o->deadline ? Carbon::parse($o->deadline) : null;
            $affected[] = [
                'id' => $id,
                'invoice' => $o->invoice_number,
                'customer' => $o->user->name ?? '-',
                'status' => $o->status,
                'old_eta' => $old->toDateString(),
                'new_eta' => $r['eta']->toDateString(),
                'deadline' => $deadline?->toDateString(),
                'needs_agreement' => $deadline ? $r['eta']->gt($deadline) : false,
            ];
        }
        return ['target_eta' => $forced[$order->id]['eta']->toDateString(), 'affected' => $affected];
    }

    /** Terapkan prioritas + hold kesepakatan. Wajib centang agreement yang melewati deadline. */
    public function applyPriority(Order $order, array $agreedIds, string $note, int $byId): void
    {
        DB::transaction(function () use ($order, $agreedIds, $note, $byId) {
            $preview = $this->previewPriority($order);
            foreach ($preview['affected'] as $a) {
                if ($a['needs_agreement'] && !in_array($a['id'], $agreedIds, true)) {
                    throw ValidationException::withMessages([
                        'agreed' => 'Kesepakatan pelanggan ' . $a['invoice'] . ' belum dicentang. Hubungi pelanggan dulu.',
                    ]);
                }
            }

            $order->forceFill(['is_priority' => true, 'is_on_hold' => false])->save();
            $this->log($order, 'priority_bump', "Order didahulukan atas kesepakatan. {$note}", $byId);

            foreach ($preview['affected'] as $a) {
                $o = Order::find($a['id']);
                if (!$o) continue;
                $mustHold = $a['needs_agreement'] || $o->status === 'processing';
                if ($mustHold) {
                    $o->forceFill([
                        'is_on_hold' => true,
                        'hold_reason' => "Didahulukan order {$order->invoice_number}. {$note}",
                        'hold_agreed_at' => $a['needs_agreement'] ? now() : null,
                        'hold_agreed_by' => $a['needs_agreement'] ? $byId : null,
                        'pre_hold_deadline' => $o->deadline,
                    ])->save();
                    if ($a['needs_agreement']) {
                        $o->forceFill(['deadline' => $a['new_eta']])->save();
                    }
                    $this->log($o, 'hold_agreement', 'Pesanan di-hold (kesepakatan). ETA baru: ' . $a['new_eta'] . '. ' . $note, $byId);
                } else {
                    $this->log($o, 'eta_shift', 'ETA bergeser ke ' . $a['new_eta'] . ' karena order prioritas. ' . $note, $byId);
                }
            }
            $this->recalculateQueue();
        });
    }

    public function updateEstimate(Order $o, float $days, string $note, int $byId): void
    {
        $old = (float) $o->estimated_work_days;
        $o->forceFill(['estimated_work_days' => $days])->save();
        $this->log($o, 'eta_update', "Estimasi kerja diubah {$old} → {$days} hari. {$note}", $byId);
        $this->recalculateQueue();
    }

    /** CS sepakati deadline baru = ETA (setelah konfirmasi pelanggan), agar tidak flagged terlambat. */
    public function agreeDeadline(Order $o, string $note, int $byId): void
    {
        $o->forceFill([
            'pre_hold_deadline' => $o->deadline,
            'deadline' => $o->estimated_finish_at,
            'hold_agreed_at' => now(),
            'hold_agreed_by' => $byId,
        ])->save();
        $this->log($o, 'deadline_agreement', 'Deadline disepakati ulang = ' . $o->estimated_finish_at . '. ' . $note, $byId);
    }

    public function releaseHold(Order $o, int $byId): void
    {
        $this->setHold($o, false, 'Hold dilepas manual oleh admin.', $byId);
        $this->recalculateQueue();
    }

    private function setHold(Order $o, bool $hold, string $reason, ?int $byId): void
    {
        $o->forceFill(['is_on_hold' => $hold, 'hold_reason' => $hold ? $reason : null])->save();
        $this->log($o, $hold ? 'hold_applied' : 'hold_released', $reason, $byId ?? auth()->id());
    }

    private function log(Order $o, string $action, string $desc, ?int $byId): void
    {
        if (!Schema::hasTable('order_histories')) return;
        OrderHistory::create([
            'order_id' => $o->id,
            'user_id' => $byId,
            'action' => $action,
            'description' => $desc,
            'notes' => $desc,
        ]);
    }
}