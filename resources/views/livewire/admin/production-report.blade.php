<div class="w-full space-y-4">
    <div class="forest-hero relative overflow-hidden rounded-3xl text-white shadow-lg p-6 sm:p-8">
        <div class="forest-dots absolute inset-0 opacity-40"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Laporan Produksi</h1>
                <p class="mt-1 text-emerald-100/75 text-sm">Output & ketepatan deadline · {{ $from }} s/d {{ $to }}</p>
            </div>
            <div class="flex flex-wrap items-end gap-2">
                <div><label class="block text-[11px] text-emerald-100/60 mb-1">Dari</label><input type="date" wire:model="from" class="px-3 py-2 rounded-xl bg-white text-brand-950 text-sm"></div>
                <div><label class="block text-[11px] text-emerald-100/60 mb-1">Sampai</label><input type="date" wire:model="to" class="px-3 py-2 rounded-xl bg-white text-brand-950 text-sm"></div>
                <a href="{{ route('admin.reports.production.pdf', ['from' => $from, 'to' => $to]) }}" target="_blank" rel="noopener" class="px-5 py-2.5 rounded-2xl bg-signal-400 text-brand-950 font-extrabold hover:bg-signal-500">Unduh PDF</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach([
            ['Batch Selesai', $output['batch']],
            ['Total m²', number_format($output['m2'],2,',','.')],
            ['Tepat Waktu', $deadline['pct_on_time'].'%'],
            ['Rata-rata Telat', $deadline['avg_late'].' hari'],
        ] as $c)
            <div class="rounded-2xl bg-white border border-ice-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ $c[0] }}</p>
                <p class="mt-1 text-lg font-extrabold text-brand-950 tabular-nums">{{ $c[1] }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-3xl bg-white border border-ice-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-ice-200"><p class="font-extrabold text-brand-950">Output per Layanan</p></div>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-[11px] uppercase text-gray-400 border-b border-ice-200">
                <th class="px-4 py-2">Layanan</th><th class="px-3 py-2 text-right">Batch</th><th class="px-3 py-2 text-right">Qty</th><th class="px-4 py-2 text-right">m²</th></tr></thead>
            <tbody>
            @forelse($output['per_service'] as $c)
                <tr class="border-b border-ice-100">
                    <td class="px-4 py-2 font-bold">{{ $c['name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ $c['batch'] }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ $c['qty'] }}</td><td class="px-4 py-2 text-right tabular-nums">{{ number_format($c['m2'],2,',','.') }}</td>
                </tr>
            @empty <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">Belum ada output pada periode ini.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</div>