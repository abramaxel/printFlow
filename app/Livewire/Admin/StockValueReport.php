<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Valuasi Stok')]
class StockValueReport extends Component
{
    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin'], true)) abort(403, 'Laporan valuasi stok hanya untuk owner.');
    }

    public function downloadPdf()
    {
        return redirect()->route('admin.reports.stock-value.pdf');
    }

    public function render()
    {
        return view('livewire.admin.stock-value-report', app(\App\Services\StockValueReportService::class)->build());
    }
}