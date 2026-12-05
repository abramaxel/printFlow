<div class="w-full space-y-4">
    <div class="forest-hero relative overflow-hidden rounded-3xl text-white shadow-lg p-6 sm:p-8">
        <div class="forest-dots absolute inset-0 opacity-40"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Laporan Keuangan</h1>
                <p class="mt-1 text-emerald-100/75 text-sm">Penerimaan kas {{ $from }} s/d {{ $to }} · piutang per hari ini</p>
            </div>
            <div class="flex flex-wrap items-end gap-2">
                <div><label class="block text-[11px] text-emerald-100/60 mb-1">Dari</label>
                    <input type="date" wire:model="from" class="px-3 py-2 rounded-xl bg-white text-brand-950 text-sm"></div>
                <div><label class="block text-[11px] text-emerald-100/60 mb-1">Sampai</label>
                    <input type="date" wire:model="to" class="px-3 py-2 rounded-xl bg-white text-brand-950 text-sm"></div>
                <a href="{{ route('admin.reports.finance.pdf', ['from' => $from, 'to' => $to]) }}" target="_blank" rel="noopener" class="px-5 py-2.5 rounded-2xl bg-signal-400 text-brand-950 font-extrabold hover:bg-signal-500">Unduh PDF</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div class="rounded-2xl bg-white border border-ice-200 p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Kas Masuk (terverifikasi)</p>
            <p class="mt-1 text-2xl font-extrabold text-brand-950 tabular-nums">Rp {{ number_format($cash['total'],0,',','.') }}</p>
            <p class="text-sm text-gray-500">{{ $cash['count'] }} pembayaran</p>
        </div>
        <div class="rounded-2xl bg-white border border-ice-200 p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Piutang</p>
            <p class="mt-1 text-2xl font-extrabold text-red-600 tabular-nums">Rp {{ number_format($receivables['total'],0,',','.') }}</p>
            <p class="text-sm text-gray-500">{{ $receivables['count'] }} invoice bersisa</p>
        </div>
    </div>

    <div class="rounded-3xl bg-white border border-ice-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-ice-200"><p class="font-extrabold text-brand-950">Umur Piutang</p></div>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-[11px] uppercase text-gray-400 border-b border-ice-200">
                <th class="px-4 py-2">Kategori</th><th class="px-3 py-2 text-right">Invoice</th><th class="px-4 py-2 text-right">Nilai</th></tr></thead>
            <tbody>
            @foreach($receivables['aging'] as $a)
                <tr class="border-b border-ice-100">
                    <td class="px-4 py-2">{{ $a['label'] }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ $a['count'] }}</td>
                    <td class="px-4 py-2 text-right tabular-nums font-bold">Rp {{ number_format($a['total'],0,',','.') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>