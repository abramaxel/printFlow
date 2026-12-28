<div class="relative overflow-hidden rounded-[2rem] bg-white border border-ice-200 shadow-sm">
    <style>
        .rt-scroll::-webkit-scrollbar{height:8px;width:8px}
        .rt-scroll::-webkit-scrollbar-track{background:#e2edf0;border-radius:8px}
        .rt-scroll::-webkit-scrollbar-thumb{background:#1d6247;border-radius:8px}
        .rt-scroll::-webkit-scrollbar-thumb:hover{background:#0a3f33}
        @keyframes rtGrow{from{transform:scaleY(0)}to{transform:scaleY(1)}}
        .rt-bar{transform-origin:bottom;animation:rtGrow .5s cubic-bezier(.2,.7,.2,1) both}
        @media (prefers-reduced-motion:reduce){.rt-bar{animation:none}}
    </style>

    <div class="forest-hero relative px-6 py-5 text-white">
        <div class="forest-dots absolute inset-0 opacity-40"></div>
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-signal-300">Pendapatan Harian</p>
                <h2 class="mt-1 text-xl font-extrabold tracking-tight">{{ $weekLabel }}</h2>
                <p class="mt-0.5 text-[11px] text-emerald-100/60">Sumber: {{ $src }}</p>
            </div>
            <div class="flex items-center gap-2">
                <div class="rounded-xl bg-white/8 border border-white/15 px-4 py-2 text-right">
                    <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-100/55">Total Minggu</p>
                    <p class="text-lg font-extrabold text-signal-300 tabular-nums">Rp {{ number_format($weekTotal,0,',','.') }}</p>
                </div>
                <button wire:click="prevWeek" class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 font-extrabold hover:bg-white/20 transition-colors" title="Minggu sebelumnya">&larr;</button>
                <button wire:click="thisWeek" class="px-3 h-10 rounded-xl bg-signal-400 text-brand-950 text-xs font-extrabold hover:bg-signal-500 transition-colors">Minggu ini</button>
                <button wire:click="nextWeek" class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 font-extrabold hover:bg-white/20 transition-colors" title="Minggu berikutnya">&rarr;</button>
            </div>
        </div>
    </div>

    <div class="p-5">
        <div class="grid grid-cols-7 gap-2">
            @foreach($days as $d)
                @php $sel = $selectedDate === $d['date']; $h = max(6, (int) round($d['revenue'] / $max * 72)); @endphp
                <button wire:click="selectDay('{{ $d['date'] }}')"
                        class="group rounded-2xl border p-2.5 flex flex-col items-center gap-1.5 transition-all hover:-translate-y-0.5 {{ $sel ? 'bg-brand-600 border-brand-600 text-white shadow-md shadow-brand-900/25' : 'bg-ice-50 border-ice-200 text-brand-900 hover:border-brand-300' }}">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider {{ $sel ? 'text-signal-300' : 'text-gray-400' }}">
                        {{ $d['dow'] }}@if($d['today'])<span class="ml-1 inline-block w-1.5 h-1.5 rounded-full {{ $sel ? 'bg-signal-300' : 'bg-signal-500' }}"></span>@endif
                    </span>
                    <span class="flex items-end h-[76px]">
                        <span class="rt-bar w-6 rounded-t-md {{ $sel ? 'bg-signal-400' : ($d['revenue'] > 0 ? 'bg-brand-500' : 'bg-ice-300') }}" style="height:{{ $h }}px"></span>
                    </span>
                    <span class="text-[11px] font-bold tabular-nums">{{ $d['dm'] }}</span>
                    <span class="text-[10px] font-extrabold tabular-nums {{ $sel ? 'text-white' : 'text-brand-700' }}">
                        {{ $d['revenue'] >= 1000 ? number_format($d['revenue']/1000,0,',','.').'k' : number_format($d['revenue'],0,',','.') }}
                    </span>
                    <span class="text-[9px] {{ $sel ? 'text-emerald-100/70' : 'text-gray-400' }}">{{ $d['count'] }} trx</span>
                </button>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-extrabold text-brand-950">Detail {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('l, d M Y') }}</p>
            <p class="text-[11px] text-gray-400 tabular-nums">Rata-rata/hari minggu ini: <b class="text-brand-800">Rp {{ number_format($weekAvg,0,',','.') }}</b></p>
        </div>
        <div class="rt-scroll mt-2 max-h-64 overflow-y-auto rounded-xl border border-ice-200">
            <table class="w-full text-sm">
                <thead class="bg-ice-50 text-[10px] uppercase tracking-wider text-gray-400 sticky top-0">
                    <tr><th class="px-4 py-2 text-left">Jam</th><th class="px-4 py-2 text-left">Invoice</th><th class="px-4 py-2 text-left">Metode</th><th class="px-4 py-2 text-right">Nominal</th></tr>
                </thead>
                <tbody class="divide-y divide-ice-100">
                    @forelse($detail as $r)
                        <tr class="hover:bg-ice-50/60">
                            <td class="px-4 py-2 tabular-nums text-gray-500">{{ $r['time'] }}</td>
                            <td class="px-4 py-2 font-mono font-bold text-brand-900">{{ $r['number'] }}</td>
                            <td class="px-4 py-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $r['method']==='Tunai' ? 'bg-signal-100 text-signal-700' : 'bg-ice-100 text-brand-700' }}">{{ $r['method'] }}</span></td>
                            <td class="px-4 py-2 text-right font-extrabold text-brand-950 tabular-nums">Rp {{ number_format($r['amount'],0,',','.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Tidak ada transaksi pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
