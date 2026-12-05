<div class="w-full space-y-4">
    <div class="forest-hero relative overflow-hidden rounded-3xl text-white shadow-lg p-6 sm:p-8">
        <div class="forest-dots absolute inset-0 opacity-40"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Margin & Diskon</h1>
                <p class="mt-1 text-emerald-100/75 text-sm">Periode {{ $from }} s/d {{ $to }} · margin atas biaya bahan (bukan laba bersih)</p>
            </div>
            <div class="flex flex-wrap items-end gap-2">
                <div><label class="block text-[11px] text-emerald-100/60 mb-1">Dari</label><input type="date" wire:model="from" class="px-3 py-2 rounded-xl bg-white text-brand-950 text-sm border border-ice-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-signal-400"></div>
                <div><label class="block text-[11px] text-emerald-100/60 mb-1">Sampai</label><input type="date" wire:model="to" class="px-3 py-2 rounded-xl bg-white text-brand-950 text-sm border border-ice-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-signal-400"></div>
                <a href="{{ route('admin.reports.profit.pdf', ['from' => $from, 'to' => $to]) }}" target="_blank" rel="noopener" class="px-5 py-2.5 rounded-2xl bg-signal-400 text-brand-950 font-extrabold hover:bg-signal-500">Unduh PDF</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach([
            ['Nilai Jual', 'Rp '.number_format($margin['total_jual'],0,',','.')],
            ['Biaya Bahan', 'Rp '.number_format($margin['total_biaya'],0,',','.')],
            ['Margin Bahan', 'Rp '.number_format($margin['total_margin'],0,',','.')],
            ['Total Diskon', 'Rp '.number_format($discount['total'],0,',','.')],
        ] as $c)
            <div class="rounded-2xl bg-white border border-ice-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ $c[0] }}</p>
                <p class="mt-1 text-lg font-extrabold text-brand-950 tabular-nums">{{ $c[1] }}</p>
            </div>
        @endforeach
    </div>

    @if($margin['no_cost_count'] > 0)
        <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
            {{ $margin['no_cost_count'] }} pesanan belum punya biaya bahan aktual (belum produksi) — marginnya belum reflects biaya sesungguhnya.
        </div>
    @endif

    <div class="rounded-3xl bg-white border border-ice-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-ice-200"><p class="font-extrabold text-brand-950">Margin per Pesanan (terendah dulu)</p></div>
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-[11px] uppercase text-gray-400 border-b border-ice-200">
                <th class="px-4 py-2">Invoice</th><th class="px-3 py-2">Pelanggan</th><th class="px-3 py-2 text-right">Jual</th><th class="px-3 py-2 text-right">Biaya</th><th class="px-3 py-2 text-right">Margin</th><th class="px-3 py-2 text-right">%</th></tr></thead>
            <tbody>
            @forelse($margin['rows'] as $r)
                <tr class="border-b border-ice-100">
                    <td class="px-4 py-2 font-bold">{{ $r['invoice'] }}</td><td class="px-3 py-2">{{ $r['customer'] }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($r['jual'],0,',','.') }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($r['biaya'],0,',','.') }}</td>
                    <td class="px-3 py-2 text-right tabular-nums {{ $r['margin']<0?'text-red-600 font-bold':'' }}">{{ number_format($r['margin'],0,',','.') }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ $r['pct'] }}%</td>
                </tr>
            @empty <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">Belum ada pesanan pada periode ini.</td></tr> @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>