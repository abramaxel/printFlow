@php
    $svg = fn($d, $cl = 'w-5 h-5') => '<svg class="'.$cl.'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="'.$d.'"/></svg>';
    $P = [
        'cart' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
        'clock' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'box' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'file' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'flask' => 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z',
        'target' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z M12 2v2m0 16v2M2 12h2m16 0h2',
        'money' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'trend' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6',
        'alert' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'check' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'arrow' => 'M14 5l7 7m0 0l-7 7m7-7H3',
        'undo' => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6',
        'plus' => 'M12 4v16m8-8H4',
        'flag' => 'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9',
        'chart' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'bolt' => 'M13 10V3L4 14h7v7l9-11h-7z',
        'printer' => 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z',
        'cal' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    ];

    $SEV = [
        'critical' => ['Mendesak', 'bg-red-600 text-white', 'border-l-red-600', 'bg-red-50', 'text-red-700'],
        'warning'  => ['Perlu ditinjau', 'bg-amber-500 text-white', 'border-l-amber-400', 'bg-amber-50', 'text-amber-700'],
        'info'     => ['Rapikan data', 'bg-sky-500 text-white', 'border-l-sky-400', 'bg-sky-50', 'text-sky-700'],
    ];

    $rangeDefs = ['7d' => '7 hari', '30d' => '30 hari', 'month' => 'Bulan ini'];
    $rangeBtns = '';
    foreach ($rangeDefs as $k => $lbl) {
        $on = $range === $k;
        $rangeBtns .= '<button type="button" wire:click="setRange(\''.$k.'\')" aria-pressed="'.($on ? 'true' : 'false').'"'
            . ' class="px-3.5 py-2 rounded-lg text-[12.5px] font-extrabold transition-all '.($on ? 'bg-brand-700 text-signal-300 shadow-sm' : 'text-brand-800/70 hover:bg-white').'">'.$lbl.'</button>';
    }

    $hero = '';
    $rows = '';
    if (count($decisions)) {
        $d = $decisions[0];
        $s = $SEV[$d['sev']];
        $hero = '<div class="relative overflow-hidden rounded-2xl border-2 border-red-300 bg-white p-5">'
            . '<div class="absolute left-0 top-0 bottom-0 w-1.5 bg-red-600"></div>'
            . '<div class="pl-3 flex flex-col lg:flex-row lg:items-center gap-4">'
            . '<div class="flex items-start gap-3.5 min-w-0 flex-1">'
            . '<span class="shrink-0 w-12 h-12 rounded-xl bg-red-600 text-white flex items-center justify-center">'.$svg($P[$d['icon']], 'w-6 h-6').'</span>'
            . '<div class="min-w-0">'
            . '<div class="flex flex-wrap items-center gap-2">'
            . '<span class="px-2 py-0.5 rounded text-[9.5px] font-extrabold uppercase tracking-wider '.$s[1].'">Prioritas 1</span>'
            . '<span class="px-2 py-0.5 rounded bg-red-50 text-red-700 text-[9.5px] font-extrabold uppercase">'.$s[0].'</span>'
            . '</div>'
            . '<p class="mt-1.5 text-lg font-extrabold text-brand-950 leading-tight">'.e($d['title']).'</p>'
            . '<p class="text-[13px] text-gray-600 mt-0.5 leading-snug">'.e($d['why']).'</p>'
            . '<p class="text-[12px] font-bold text-brand-800 mt-1 tabular-nums">'.e($d['meta']).'</p>'
            . '</div></div>'
            . '<a href="'.$d['url'].'" class="shrink-0 inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-red-600 text-white text-[14px] font-extrabold hover:bg-red-700 shadow-md shadow-red-500/25 transition-all whitespace-nowrap">'
            . e($d['cta']).' '.$svg($P['arrow'], 'w-4 h-4').'</a>'
            . '</div></div>';

        foreach (array_slice($decisions, 1) as $i => $d) {
            $s = $SEV[$d['sev']];
            $rows .= '<a href="'.$d['url'].'" class="group flex items-center gap-3.5 px-5 py-3.5 border-l-4 '.$s[2].' hover:bg-ice-50 transition-colors">'
                . '<span class="shrink-0 w-6 h-6 rounded-lg bg-ice-200 text-brand-800 flex items-center justify-center text-[11px] font-black tabular-nums">'.($i + 2).'</span>'
                . '<span class="shrink-0 w-9 h-9 rounded-lg '.$s[3].' '.$s[4].' flex items-center justify-center">'.$svg($P[$d['icon']], 'w-[18px] h-[18px]').'</span>'
                . '<div class="min-w-0 flex-1">'
                . '<p class="text-[14px] font-extrabold text-brand-950 leading-tight truncate">'.e($d['title']).'</p>'
                . '<p class="text-[11.5px] text-gray-500 truncate">'.e($d['meta']).'</p>'
                . '</div>'
                . '<span class="shrink-0 hidden sm:inline-flex px-2 py-0.5 rounded text-[9.5px] font-extrabold uppercase '.$s[1].'">'.$s[0].'</span>'
                . '<span class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-ice-300 text-brand-800 text-[12px] font-extrabold group-hover:bg-brand-700 group-hover:text-signal-300 group-hover:border-brand-700 transition-colors whitespace-nowrap">'
                . e($d['cta']).' '.$svg($P['arrow'], 'w-3.5 h-3.5').'</span>'
                . '</a>';
        }
    }

    $decisionBody = count($decisions)
        ? $hero . ($rows !== '' ? '<div class="mt-3 rounded-2xl border border-ice-200 bg-white overflow-hidden divide-y divide-ice-100">'.$rows.'</div>' : '')
        : '<div class="rounded-2xl border-2 border-signal-400 bg-white p-8 text-center">'
            . '<span class="inline-flex w-14 h-14 rounded-full bg-signal-400 text-brand-950 items-center justify-center mx-auto">'.$svg($P['check'], 'w-7 h-7').'</span>'
            . '<p class="mt-3 text-lg font-extrabold text-brand-950">Semua beres</p>'
            . '<p class="mt-1 text-[13px] text-gray-500">Tidak ada persetujuan, penagihan, atau data yang menunggu Anda.</p></div>';

    $pipeCells = '';
    foreach ($pipeline as $p) {
        $inner = '<span class="block w-full h-1 rounded-full mb-2.5" style="background:'.$p['hue'].'"></span>'
            . '<span class="block text-2xl font-extrabold text-brand-950 tabular-nums leading-none">'.$p['count'].'</span>'
            . '<span class="block mt-1.5 text-[11px] font-bold text-gray-500 leading-tight">'.e($p['label']).'</span>';
        $pipeCells .= $p['url']
            ? '<a href="'.$p['url'].'" class="rounded-xl border border-ice-200 bg-ice-50/70 p-3.5 hover:bg-white hover:border-brand-300 hover:shadow-sm transition-all">'.$inner.'</a>'
            : '<div class="rounded-xl border border-ice-200 bg-ice-50/70 p-3.5">'.$inner.'</div>';
    }

    $trendBtns = '';
    foreach (['revenue' => 'Pendapatan', 'purchase' => 'Pembelian'] as $k => $lbl) {
        $on = $trend === $k;
        $trendBtns .= '<button type="button" wire:click="setTrend(\''.$k.'\')" class="px-3 py-1.5 rounded-lg text-[11.5px] font-extrabold transition-all '.($on ? 'bg-brand-700 text-signal-300' : 'text-brand-800/60 hover:bg-ice-100').'">'.$lbl.'</button>';
    }

    $fmtShort = function ($v) {
        $v = (float) $v;
        if ($v >= 1000000000) return rtrim(rtrim(number_format($v / 1000000000, 1, '.', ''), '0'), '.') . 'M';
        if ($v >= 1000000) return rtrim(rtrim(number_format($v / 1000000, 1, '.', ''), '0'), '.') . 'jt';
        if ($v >= 1000) return rtrim(rtrim(number_format($v / 1000, 1, '.', ''), '0'), '.') . 'rb';
        return number_format($v, 0, ',', '.');
    };

    $trendBars = '';
    foreach ($trendRows as $i => $t) {
        $trendBars .= '<div class="flex-1 min-w-0 flex flex-col items-center gap-1.5">'
            . '<span class="text-[10px] font-extrabold text-brand-800 tabular-nums">'.$fmtShort($t['value']).'</span>'
            . '<div class="w-full flex items-end justify-center" style="height:104px">'
            . '<div class="cc-grow w-full max-w-[2.75rem] rounded-t-lg" style="height:'.$t['bar'].'%;background:linear-gradient(180deg,#1d6247,#0a3f33);animation-delay:'.($i * 60).'ms"></div>'
            . '</div>'
            . '<span class="text-[10px] font-bold text-gray-400 whitespace-nowrap">'.e($t['label']).'</span>'
            . '</div>';
    }

    $healthy = (int) $metrics['healthy_pct'];
    $barHue = $healthy >= 80 ? '#1d6247' : ($healthy >= 50 ? '#f59e0b' : '#dc2626');
    $prodLink = $prodUrl ? '<a href="'.$prodUrl.'" class="inline-flex items-center gap-1.5 text-[12px] font-extrabold text-brand-700 hover:text-brand-600 transition-colors">Buka antrian '.$svg($P['arrow'], 'w-3.5 h-3.5').'</a>' : '';
    $invLink = $invUrl ? '<a href="'.$invUrl.'" class="inline-flex items-center gap-1.5 text-[12px] font-extrabold text-brand-700 hover:text-brand-600 transition-colors">Dashboard stok '.$svg($P['arrow'], 'w-3.5 h-3.5').'</a>' : '';
@endphp

<div class="w-full space-y-5">
    <style>
        .cc-dots { background-image: radial-gradient(rgba(10,63,51,.09) 1px, transparent 1px); background-size: 18px 18px }
        @keyframes ccRise { from { opacity:0; transform:translateY(10px) } to { opacity:1; transform:none } }
        .cc-rise { animation: ccRise .4s cubic-bezier(.2,.7,.2,1) both }
        @keyframes ccGrow { from { transform: scaleY(0) } to { transform: scaleY(1) } }
        .cc-grow { transform-origin: bottom; animation: ccGrow .55s cubic-bezier(.2,.7,.2,1) both }
        .cc-scroll::-webkit-scrollbar { height: 8px; width: 8px }
        .cc-scroll::-webkit-scrollbar-track { background: #e2edf0; border-radius: 8px }
        .cc-scroll::-webkit-scrollbar-thumb { background: #1d6247; border-radius: 8px }
        @media (prefers-reduced-motion: reduce) { .cc-rise, .cc-grow { animation: none !important } }
    </style>

    <header class="cc-rise">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[.24em] text-brand-700/50">Ringkasan Owner</p>
                <h1 class="mt-1.5 text-[1.9rem] sm:text-[2.15rem] font-extrabold tracking-tight text-brand-950 leading-none">Command Center</h1>
                <p class="mt-2 text-[14px] text-gray-600">
                    {{ $summary }} &middot; performa <b class="text-brand-800">{{ $rangeLabel }}</b>
                </p>
            </div>

            <div class="shrink-0 flex flex-col items-start lg:items-end gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-[.16em] text-brand-800/45">Periode</span>
                    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-ice-200/80 border border-ice-300">{!! $rangeBtns !!}</div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-ice-300 text-[11px] font-bold text-gray-500 tabular-nums">
                        {!! $svg($P['clock'], 'w-3.5 h-3.5') !!} Diperiksa {{ $checkedAt }}
                    </span>
                    <button type="button" wire:click="refreshNow" wire:loading.attr="disabled" wire:target="refreshNow"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-ice-300 text-[11.5px] font-extrabold text-brand-800 hover:bg-ice-100 transition-colors disabled:opacity-60">
                        {!! $svg($P['undo'], 'w-3.5 h-3.5') !!}
                        <span wire:loading.remove wire:target="refreshNow">Segarkan</span>
                        <span wire:loading wire:target="refreshNow">Memuat</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <section class="cc-rise" style="animation-delay:.06s">
        <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
            <div>
                <h2 class="text-[15px] font-extrabold text-brand-950 flex items-center gap-2">
                    Perlu keputusan Anda
                    <span class="px-2 py-0.5 rounded-full bg-brand-700 text-signal-300 text-[11px] font-black tabular-nums">{{ $decisionTotal }}</span>
                </h2>
                <p class="text-[12px] text-gray-500 mt-0.5">Diurutkan dari dampak terbesar. Kerjakan dari nomor 1.</p>
            </div>
        </div>
        <div wire:loading.class="opacity-50 pointer-events-none" class="transition-opacity duration-200">{!! $decisionBody !!}</div>
    </section>

    <section class="cc-rise" style="animation-delay:.12s">
        <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
            <div>
                <h2 class="text-[15px] font-extrabold text-brand-950">Performa {{ $rangeLabel }}</h2>
                <p class="text-[12px] text-gray-500 mt-0.5">Uang masuk, uang keluar, dan yang masih tertahan di pelanggan.</p>
            </div>
            {!! $invLink !!}
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
            <div class="forest-hero relative overflow-hidden rounded-2xl p-5 text-white shadow-lg shadow-brand-950/20">
                <div class="forest-dots absolute inset-0 opacity-40"></div>
                <div class="relative">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-[10px] font-bold uppercase tracking-[.2em] text-emerald-100/55">Pendapatan terverifikasi</p>
                        <span class="shrink-0 w-8 h-8 rounded-lg bg-signal-400 text-brand-950 flex items-center justify-center">{!! $svg($P['money'], 'w-4 h-4') !!}</span>
                    </div>
                    <p class="mt-2.5 text-[1.75rem] font-extrabold text-signal-300 tabular-nums leading-none">Rp {{ number_format($metrics['revenue'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-[11.5px] text-emerald-100/60">Hanya pembayaran yang sudah diverifikasi admin.</p>
                    <div class="mt-3.5 flex flex-wrap gap-1.5">
                        <span class="px-2.5 py-1 rounded-full bg-signal-400 text-brand-950 text-[10px] font-extrabold uppercase tabular-nums">{{ $metrics['bpb_count'] }} BPB masuk</span>
                        <span class="px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-[10px] font-bold text-white tabular-nums">{{ $metrics['new_orders'] }} pesanan baru</span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white border border-ice-200 p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[10px] font-bold uppercase tracking-[.2em] text-gray-400">Biaya &amp; margin</p>
                    <span class="shrink-0 w-8 h-8 rounded-lg bg-ice-100 text-brand-700 flex items-center justify-center">{!! $svg($P['trend'], 'w-4 h-4') !!}</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase text-gray-400">Pembelian bahan</p>
                        <p class="mt-0.5 text-[15px] font-extrabold text-brand-950 tabular-nums">Rp {{ number_format($metrics['purchases'], 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase text-gray-400">Selisih</p>
                        <p class="mt-0.5 text-[15px] font-extrabold tabular-nums {{ $metrics['margin'] >= 0 ? 'text-signal-600' : 'text-red-600' }}">Rp {{ number_format($metrics['margin'], 0, ',', '.') }}</p>
                    </div>
                </div>
                <div class="mt-3.5 pt-3 border-t border-ice-100 flex items-center justify-between gap-3">
                    <span class="text-[12px] text-gray-500">Rasio selisih</span>
                    <span class="text-[15px] font-extrabold tabular-nums {{ $metrics['margin_pct'] >= 0 ? 'text-brand-800' : 'text-red-600' }}">{{ $metrics['margin_pct'] }}%</span>
                </div>
                <p class="mt-2 text-[11px] text-gray-400 leading-snug">Pendapatan dikurangi pembelian bahan periode ini. Belum termasuk biaya operasional lain.</p>
            </div>

            <div class="rounded-2xl bg-white border-2 {{ $metrics['overdue_count'] > 0 ? 'border-red-300' : 'border-ice-200' }} p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[10px] font-bold uppercase tracking-[.2em] text-gray-400">Piutang belum lunas</p>
                    <span class="shrink-0 w-8 h-8 rounded-lg {{ $metrics['overdue_count'] > 0 ? 'bg-red-600 text-white' : 'bg-signal-100 text-signal-700' }} flex items-center justify-center">
                        {!! $svg($metrics['overdue_count'] > 0 ? $P['alert'] : $P['check'], 'w-4 h-4') !!}
                    </span>
                </div>
                <p class="mt-2.5 text-[1.6rem] font-extrabold text-brand-950 tabular-nums leading-none">Rp {{ number_format($metrics['receivable'], 0, ',', '.') }}</p>
                <p class="mt-1.5 text-[11.5px] text-gray-500 tabular-nums">{{ $metrics['open_count'] }} invoice belum lunas</p>
                <div class="mt-3.5">
                    <div class="h-2 rounded-full bg-ice-200 overflow-hidden">
                        <div class="h-full rounded-full" style="width: {{ max(2, $healthy) }}%; background: {{ $barHue }}"></div>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] font-bold">
                        <span class="text-gray-500 tabular-nums">{{ $healthy }}% masih dalam tempo</span>
                        <span class="{{ $metrics['overdue_count'] > 0 ? 'text-red-600' : 'text-signal-600' }} tabular-nums">{{ $metrics['overdue_count'] }} lewat tempo</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="rounded-xl bg-white border border-ice-200 px-4 py-3 flex items-center gap-3">
                <span class="shrink-0 w-9 h-9 rounded-lg bg-ice-100 text-brand-700 flex items-center justify-center">{!! $svg($P['plus'], 'w-4 h-4') !!}</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Pesanan baru</p>
                    <p class="text-lg font-extrabold text-brand-950 tabular-nums leading-tight">{{ $metrics['new_orders'] }}</p>
                </div>
            </div>
            <div class="rounded-xl bg-white border border-ice-200 px-4 py-3 flex items-center gap-3">
                <span class="shrink-0 w-9 h-9 rounded-lg bg-signal-100 text-signal-700 flex items-center justify-center">{!! $svg($P['flag'], 'w-4 h-4') !!}</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Selesai diserahkan</p>
                    <p class="text-lg font-extrabold text-brand-950 tabular-nums leading-tight">{{ $metrics['done_orders'] }}</p>
                </div>
            </div>
            <div class="rounded-xl bg-white border border-ice-200 px-4 py-3 flex items-center gap-3">
                <span class="shrink-0 w-9 h-9 rounded-lg {{ $metrics['pr_pending'] > 0 ? 'bg-amber-100 text-amber-700' : 'bg-ice-100 text-brand-700' }} flex items-center justify-center">{!! $svg($P['cart'], 'w-4 h-4') !!}</span>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">PR menunggu</p>
                    <p class="text-lg font-extrabold text-brand-950 tabular-nums leading-tight">{{ $metrics['pr_pending'] }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="cc-rise grid grid-cols-1 xl:grid-cols-12 gap-3" style="animation-delay:.18s">
        <div class="xl:col-span-7 rounded-2xl bg-white border border-ice-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-ice-50 border-b border-ice-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[14px] font-extrabold text-brand-950">Alur produksi sekarang</h2>
                    <p class="text-[11.5px] text-gray-500 tabular-nums">{{ $pipeTotal }} pesanan aktif &middot; klik tahap untuk membuka</p>
                </div>
                {!! $prodLink !!}
            </div>
            <div class="p-4 grid grid-cols-2 sm:grid-cols-3 gap-2.5">{!! $pipeCells !!}</div>
        </div>

        <div class="xl:col-span-5 rounded-2xl bg-white border border-ice-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-ice-50 border-b border-ice-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[14px] font-extrabold text-brand-950">Tren 6 bulan</h2>
                    <p class="text-[11.5px] text-gray-500">{{ $trend === 'purchase' ? 'Nilai pembelian bahan' : 'Pendapatan terverifikasi' }}</p>
                </div>
                <div class="inline-flex items-center gap-1 p-1 rounded-lg bg-ice-200/70">{!! $trendBtns !!}</div>
            </div>
            <div class="p-5">
                <div class="cc-scroll flex items-end gap-2.5 overflow-x-auto pb-1">{!! $trendBars !!}</div>
                <p class="mt-3 text-[11px] text-gray-400">Angka di atas batang adalah nilai periode tersebut.</p>
            </div>
        </div>
    </section>

    <p class="text-[11px] text-gray-400 pb-2">
      Sumber: pembayaran terverifikasi, dokumen penerimaan barang (BPB), invoice terbuka, dan stok bersih bahan. Diperiksa {{ $checkedAt }}.
    </p>
</div>