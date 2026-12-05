<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Laporan MRP')]
class MrpReport extends Component
{
    public function mount(): void
    {
        $role = (string) (auth()->user()->role ?? '');
        if (!in_array($role, ['owner', 'super_admin'], true)) {
            abort(403, 'Laporan MRP hanya untuk owner.');
        }
    }

    public function downloadPdf()
    {
        return redirect()->route('admin.reports.mrp.pdf');
    }

    public function render()
    {
        return view('livewire.admin.mrp-report', app(\App\Services\MrpReportService::class)->build());
    }
}