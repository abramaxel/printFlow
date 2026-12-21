@props(['orderId' => null])
@php
    $oid = $orderId ?? (request()->route('order')?->id ?? request()->route('id'));
    $o = $oid ? \App\Models\Order::with('items')->find($oid) : null;
    $lvl = \App\Support\OrderJourney::levelFor(auth()->user()->role ?? null);
    $j = $o ? \App\Support\OrderJourney::build($o, $lvl) : null;
    $JP = [
        'check' => 'M5 13l4 4L19 7',
        'shield' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'printer' => 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z',
        'truck' => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1',
        'alert' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'clock' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'box' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'flag' => 'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9',
        'undo' => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6',
        'x' => 'M6 18L18 6M6 6l12 12',
    ];
    $jp = fn ($k, $c = 'w-4 h-4') => '<svg class="' . $c . '" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="' . ($JP[$k] ?? $JP['clock']) . '"/></svg>';
    $tones = ['success' => ['bg' => 'bg-brand-600', 'ring' => 'ring-brand-200', 'txt' => 'text-brand-800', 'chip' => 'bg-brand-100 text-brand-800'], 'warning' => ['bg' => 'bg-amber-500', 'ring' => 'ring-amber-200', 'txt' => 'text-amber-800', 'chip' => 'bg-amber-100 text-amber-800'], 'danger' => ['bg' => 'bg-red-600', 'ring' => 'ring-red-200', 'txt' => 'text-red-700', 'chip' => 'bg-red-100 text-red-700'], 'info' => ['bg' => 'bg-blue-600', 'ring' => 'ring-blue-200', 'txt' => 'text-blue-700', 'chip' => 'bg-blue-100 text-blue-700'], 'neutral' => ['bg' => 'bg-gray-400', 'ring' => 'ring-gray-200', 'txt' => 'text-gray-600', 'chip' => 'bg-gray-100 text-gray-600']];
    $stages = ['Antre Konfirmasi', 'Sedang Dicetak', 'Quality Control', 'Siap Kirim', 'Selesai'];
    $cur = $j ? \App\Support\OrderJourney::stageIndex($j['stage']) : 0;
@endphp
@if($j)
<section class="rounded-2xl border border-ice-200 bg-white overflow-hidden">
    <style>
        .oj-scroll::-webkit-scrollbar{width:8px}
        .oj-scroll::-webkit-scrollbar-track{background:#ECFDF5;border-radius:8px}
        .oj-scroll::-webkit-scrollbar-thumb{background:#134E4A;border-radius:8px}
        .oj-scroll::-webkit-scrollbar-thumb:hover{background:#0A3F33}
        @keyframes ojIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
        .oj-item{animation:ojIn .45s cubic-bezier(.2,.7,.2,1) both}
    </style>
    <div class="forest-hero relative px-5 sm:px-6 py-4">
        <div class="forest-dots absolute inset-0 opacity-40"></div>
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-signal-300">Perjalanan Pesanan</p>
                <h3 class="mt-0.5 text-lg font-extrabold text-white tracking-tight">{{ $j['invoice'] }}</h3>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-signal-400/40 text-signal-300 text-[11px] font-extrabold uppercase tracking-wide">{!! $jp('eye', 'w-3.5 h-3.5') !!} {{ $j['viewer'] }}</span>
        </div>
        <div class="relative z-10 mt-4 flex flex-wrap items-center gap-1.5">
            @foreach($stages as $i => $st)
                @if($i > 0)<span class="text-emerald-200/50 text-xs">›</span>@endif
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wide {{ $i < $cur ? 'bg-signal-400 text-brand-950' : ($i === $cur ? 'bg-white text-brand-900 ring-2 ring-signal-400' : 'bg-white/10 text-emerald-100/60') }}">
                    @if($i < $cur){!! $jp('check', 'w-3 h-3') !!}@elseif($i === $cur){!! $jp('clock', 'w-3 h-3') !!}@endif{{ $st }}
                </span>
            @endforeach
        </div>
    </div>
    <div class="px-5 sm:px-6 py-4 border-b border-ice-200 bg-ice-50/60">
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <p class="font-extrabold text-brand-950">{{ $j['stage'] }} · <span class="text-brand-700">{{ $j['pct'] }}% terkirim</span></p>
            <p class="text-gray-500 font-semibold">{{ rtrim(rtrim(number_format($j['delivered'], 4, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format($j['total'], 4, '.', ''), '0'), '.') }} unit</p>
        </div>
        <div class="mt-2 h-2 rounded-full bg-ice-200 overflow-hidden">
            <div class="h-full rounded-full bg-gradient-to-r from-brand-600 to-signal-400 transition-all duration-500" style="width: {{ $j['pct'] }}%"></div>
        </div>
        <div class="mt-2 flex flex-wrap gap-2 text-[11px] font-bold">
            <span class="px-2 py-0.5 rounded bg-brand-100 text-brand-800">Lulus QC: {{ rtrim(rtrim(number_format($j['passed'], 4, '.', ''), '0'), '.') }}</span>
            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800">Cetak ulang: {{ rtrim(rtrim(number_format($j['rework'], 4, '.', ''), '0'), '.') }}</span>
            <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-700">Terkirim: {{ rtrim(rtrim(number_format($j['delivered'], 4, '.', ''), '0'), '.') }}</span>
        </div>
    </div>
    <div class="oj-scroll max-h-[420px] overflow-y-auto px-5 sm:px-6 py-4">
        @forelse($j['events'] as $i => $e)
            @php $tn = $tones[$e['tone']] ?? $tones['neutral']; @endphp
            <div class="oj-item relative pl-9 pb-5 {{ $loop->last ? 'pb-1' : '' }}" style="animation-delay: {{ min($i * 60, 400) }}ms">
                @unless($loop->last)<span class="absolute left-[13px] top-7 bottom-0 w-0.5 bg-ice-200"></span>@endunless
                <span class="absolute left-0 top-0.5 w-7 h-7 rounded-full {{ $tn['bg'] }} text-white flex items-center justify-center ring-4 {{ $tn['ring'] }}">{!! $jp($e['icon'], 'w-3.5 h-3.5') !!}</span>
                <div class="rounded-xl border border-ice-200 bg-white px-4 py-3 hover:border-brand-300 hover:shadow-sm transition-all">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-extrabold {{ $tn['txt'] }}">{{ $e['title'] }}</p>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $tn['chip'] }}">{{ $e['badge'] }}</span>
                    </div>
                    @if(!empty($e['detail']))<p class="mt-1 text-sm text-gray-600 leading-relaxed">{{ $e['detail'] }}</p>@endif
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-gray-400 font-semibold">
                        <span>{{ \Illuminate\Support\Carbon::parse($e['t'])->format('d M Y, H:i') }}</span>
                        @if(!empty($e['actor']))<span class="px-1.5 py-0.5 rounded bg-ice-100 text-brand-700">oleh {{ $e['actor'] }}</span>@endif
                        @foreach(($e['meta'] ?? []) as $mk => $mv)
                            <span class="px-1.5 py-0.5 rounded bg-ice-100 text-brand-700">{{ $mk }}: {{ rtrim(rtrim(number_format((float) $mv, 4, '.', ''), '0'), '.') }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500 font-semibold py-6 text-center">Belum ada perjalanan tercatat untuk pesanan ini.</p>
        @endforelse
    </div>
</section>
@endif