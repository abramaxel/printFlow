<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Laporan Margin & Diskon')]
class ProfitReport extends Component
{
    public string $from = '';
    public string $to = '';

    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin'], true)) abort(403, 'Laporan profit hanya untuk owner.');
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function downloadPdf()
    {
        return redirect()->route('admin.reports.profit.pdf', ['from' => $this->from, 'to' => $this->to]);
    }

    public function render()
    {
        return view('livewire.admin.profit-report', app(\App\Services\ProfitReportService::class)->build($this->from, $this->to));
    }
}