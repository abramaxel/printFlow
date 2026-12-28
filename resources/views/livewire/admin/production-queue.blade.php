@php
    $P = [
        'printer' => 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z',
        'box'     => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'shield'  => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'truck'   => 'M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0 2 2 0 00-4 0zm10 0a2 2 0 104 0 2 2 0 00-4 0z',
        'alert'   => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'check'   => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'clock'   => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'bolt'    => 'M13 10V3L4 14h7v7l9-11h-7z',
        'search'  => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
        'copy'    => 'M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z',
        'arrow'   => 'M14 5l7 7m0 0l-7 7m7-7H3',
        'undo'    => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6',
        'x'       => 'M6 18L18 6M6 6l12 12',
        'cart'    => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
        'flag'    => 'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9',
        'note'    => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'phone'   => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
        'eye'     => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
    ];
    $pic = fn($k, $c = 'w-5 h-5') => '<svg class="' . $c . '" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="' . ($P[$k] ?? $P['box']) . '"/></svg>';

    $stageMeta = [
        'awaiting'   => ['Antre Konfirmasi', 'bg-amber-100 text-amber-800', 'clock'],
        'processing' => ['Sedang Dicetak', 'bg-brand-200 text-brand-900', 'printer'],
        'qc'         => ['Quality Control', 'bg-brand-300 text-brand-950', 'shield'],
        'shipping'   => ['Siap Kirim', 'bg-signal-200 text-brand-950', 'truck'],
    ];
    $chips = [
        ['all', 'Total Antrian', 'box', $stats['total']],
        ['awaiting', 'Antre Konfirmasi', 'clock', $stats['awaiting']],
        ['processing', 'Sedang Dicetak', 'printer', $stats['processing']],
        ['qc', 'Quality Control', 'shield', $stats['qc']],
        ['shipping', 'Siap Kirim', 'truck', $stats['shipping']],
        ['blocked', 'Tertahan Stok', 'alert', $stats['blocked']],
    ];
@endphp

<div class="w-full space-y-6" x-data="{ pqConfirm(msg, method, args) { Swal.fire({ title: 'Konfirmasi', text: msg, icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal', background: '#FFFBEB', color: '#374151', iconColor: '#F59E0B', confirmButtonColor: '#F59E0B', cancelButtonColor: '#FFFFFF', customClass: { popup: 'pq-swal-popup', title: 'pq-swal-title', confirmButton: 'pq-swal-confirm', cancelButton: 'pq-swal-cancel' }, reverseButtons: true, focusCancel: true }).then(function (r) { if (r.isConfirmed) $wire.call(method, ...args); }); } }">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.28/dist/sweetalert2.all.min.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>.pq-swal-popup{font-family:'Inter',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;border-radius:1rem;border:1px solid #FDE68A;box-shadow:0 20px 40px -12px rgb(120 53 15 / .25);}.pq-swal-title{color:#111827;font-weight:700;letter-spacing:-0.01em;}.swal2-html-container{color:#4B5563;}.pq-swal-confirm{color:#111827 !important;font-weight:700;border-radius:0.625rem;padding:0.625rem 1.25rem;box-shadow:none !important;}.pq-swal-cancel{color:#374151 !important;font-weight:600;border:1px solid #D1D5DB !important;border-radius:0.625rem;padding:0.625rem 1.25rem;box-shadow:none !important;}</style>

    <style>
        @keyframes pqRise { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        .pq-rise { animation: pqRise .5s cubic-bezier(.2,.7,.2,1) both; }
        @keyframes pqLive { 0%,100% { box-shadow: 0 0 0 0 rgba(220,38,38,.4); } 50% { box-shadow: 0 0 0 10px rgba(220,38,38,0); } }
        .pq-live { animation: pqLive 2.2s ease-out infinite; }
        @keyframes pqFlow { 0% { background-position: 0 0; } 100% { background-position: 28px 0; } }
        .pq-flow { background-image: repeating-linear-gradient(45deg, rgba(200,236,63,.35) 0 6px, transparent 6px 14px); animation: pqFlow 1.1s linear infinite; }
        .pq-scroll::-webkit-scrollbar { height: 8px; width: 8px; }
        .pq-scroll::-webkit-scrollbar-track { background: #e2edf0; border-radius: 8px; }
        .pq-scroll::-webkit-scrollbar-thumb { background: #1d6247; border-radius: 8px; }
        .pq-scroll::-webkit-scrollbar-thumb:hover { background: #0a3f33; }
        .pq-select { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' stroke='%230a3f33' stroke-width='2.5' viewBox='0 0 24 24'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right .85rem center; background-size: 1rem; }
        @media (prefers-reduced-motion: reduce) { .pq-rise, .pq-live, .pq-flow { animation: none !important; } }
    </style>

    {{-- ===== TOAST ===== --}}
    @if(session('queue_success') || session('queue_error'))
        @php $ok = (bool) session('queue_success'); @endphp
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-cloak
             x-transition:leave="transition ease-in duration-300"
             x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-3"
             class="fixed top-24 right-4 sm:right-6 z-[70] max-w-sm" role="status" aria-live="polite">
            <div class="relative overflow-hidden rounded-2xl px-5 py-4 shadow-2xl flex items-start gap-3 {{ $ok ? 'forest-hero shadow-brand-950/40' : 'bg-red-600 shadow-red-900/40' }}">
                @if($ok)<div class="forest-dots absolute inset-0 opacity-40"></div>@endif
                <span class="relative z-10 shrink-0 w-9 h-9 rounded-xl flex items-center justify-center {{ $ok ? 'bg-signal-400 text-brand-950' : 'bg-white/20 text-white' }}">
                    {!! $pic($ok ? 'check' : 'alert', 'w-5 h-5') !!}
                </span>
                <p class="relative z-10 flex-1 text-base font-bold text-white">{{ session('queue_success') ?? session('queue_error') }}</p>
                <button type="button" @click="show = false" class="relative z-10 shrink-0 text-white/60 hover:text-white transition-colors">{!! $pic('x', 'w-4 h-4') !!}</button>
            </div>
        </div>
    @endif

    {{-- ===== HERO ===== --}}
    <div class="forest-hero relative overflow-hidden rounded-3xl text-white px-6 py-6 sm:px-8 sm:py-7 shadow-lg shadow-brand-950/25 pq-rise">
        <div class="forest-dots absolute inset-0 opacity-45"></div>
        <div class="absolute -top-24 -left-16 w-72 h-72 rounded-full bg-emerald-500/15 blur-3xl"></div>
        <div class="absolute -bottom-24 right-0 w-64 h-64 rounded-full bg-signal-400/10 blur-3xl"></div>
        <div class="absolute inset-y-0 left-1/2 w-28 rotate-12 bg-gradient-to-b from-signal-400/0 via-signal-400/10 to-signal-400/0 blur-2xl"></div>

        <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-5">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.24em] text-signal-300">Lantai Produksi</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Antrian Produksi</h1>
                <p class="mt-2 text-base text-emerald-100/75 max-w-2xl">Konfirmasi ambil bahan, jalankan cetak, lalu lulus QC. Diurutkan: antre konfirmasi &rarr; deadline terdekat.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('admin.production.requests') }}" class="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-white/10 border border-white/15 text-sm font-bold hover:bg-white/20 transition-colors">
                    {!! $pic('cart', 'w-4 h-4') !!} Ajukan Purchase Request
                </a>
                <a href="{{ route('admin.inventory') }}" class="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-signal-400 text-brand-950 text-sm font-extrabold hover:bg-signal-500 hover:-translate-y-0.5 shadow-md shadow-signal-400/25 transition-all">
                    {!! $pic('box', 'w-4 h-4') !!} Cek Stok Gudang
                </a>
            </div>
        </div>

        <div class="relative z-10 mt-7 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach($chips as $c)
                <button type="button" wire:click="setStage('{{ $c[0] }}')"
                        class="text-left rounded-2xl px-4 py-3 border transition-all hover:-translate-y-0.5 {{ $stage === $c[0] ? 'bg-signal-400 border-signal-400 text-brand-950' : ($c[0] === 'blocked' && $c[3] > 0 ? 'bg-red-500/20 border-red-400/40 text-white hover:bg-red-500/30' : 'bg-white/5 border-white/10 text-white hover:bg-white/10') }}">
                    <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] {{ $stage === $c[0] ? 'text-brand-900/70' : 'text-emerald-100/60' }}">
                        {!! $pic($c[2], 'w-3.5 h-3.5') !!} {{ $c[1] }}
                    </span>
                    <span class="mt-1 block text-2xl font-extrabold tabular-nums">{{ $c[3] }}</span>
                </button>
            @endforeach
        </div>
    </div>
     @if(($stats['incoming'] ?? 0) > 0)
        <div class="forest-hero relative overflow-hidden rounded-[2rem] px-6 py-5 text-white shadow-lg shadow-brand-950/20 pq-rise">
            <div class="forest-dots absolute inset-0 opacity-45"></div>
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-signal-400 via-brand-400 to-signal-400"></div>
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-4 pt-1">
                <div class="flex items-center gap-4 min-w-0">
                    <span class="shrink-0 w-12 h-12 rounded-2xl bg-signal-400 text-brand-950 flex items-center justify-center">{!! $pic('truck', 'w-6 h-6') !!}</span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-signal-300">Bahan Sedang Dalam Pengadaan</p>
                        <h2 class="mt-1 text-lg font-extrabold tracking-tight">{{ $stats['incoming'] }} item menunggu kedatangan barang</h2>
                        <p class="text-sm text-emerald-100/75">PR sudah disetujui owner. Catat penerimaan agar pesanan bisa lanjut cetak.</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('admin.production.requests') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 border border-white/15 text-sm font-bold hover:bg-white/20 transition-colors">{!! $pic('list', 'w-4 h-4') !!} Lihat PR Disetujui</a>
                    <a href="{{ route('admin.goods-receipt') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-signal-400 text-brand-950 text-sm font-extrabold hover:bg-signal-500 transition-colors">{!! $pic('truck', 'w-4 h-4') !!} Penerimaan Barang</a>
                </div>
            </div>
        </div>
    @endif


    {{-- ===== CONTROL BAR ===== --}}
    <div class="sticky top-24 z-20 rounded-[1.75rem] bg-white/85 backdrop-blur-xl border border-ice-200 shadow-xl shadow-brand-950/5 p-4 pq-rise">
        <div class="flex flex-col lg:flex-row gap-3 lg:items-center">
            <div class="relative flex-1 min-w-0">
                <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-brand-400">{!! $pic('search', 'w-4 h-4') !!}</span>
                <input type="text" wire:model.live.debounce.300ms="search"
                       placeholder="Cari invoice, pelanggan, telepon, layanan, atau bahan..."
                       class="w-full pl-11 pr-10 py-3 text-base border border-ice-300 rounded-2xl bg-ice-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 transition-all">
                <span wire:loading wire:target="search" class="absolute inset-y-0 right-0 pr-4 flex items-center">
                    <svg class="w-4 h-4 animate-spin text-brand-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.4 0 0 5.4 0 12h4z"/></svg>
                </span>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <select wire:model.live="sort" class="pq-select pl-4 pr-10 py-3 text-sm font-bold text-brand-800 border border-ice-300 rounded-2xl bg-ice-50 focus:outline-none focus:ring-2 focus:ring-brand-500/25 cursor-pointer">
                    <option value="priority">Urut: Prioritas kerja</option>
                    <option value="deadline">Urut: Deadline terdekat</option>
                    <option value="newest">Urut: Terbaru masuk</option>
                </select>
                @if($hasFilter)
                    <button type="button" wire:click="clearFilters" class="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-red-50 text-red-600 text-sm font-bold hover:bg-red-100 transition-colors">
                        {!! $pic('undo', 'w-4 h-4') !!} Reset
                    </button>
                @endif
            </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
            @foreach([['all','Semua Tahap'],['awaiting','Antre Konfirmasi'],['processing','Sedang Dicetak'],['qc','Quality Control'],['shipping','Siap Kirim'],['blocked','Tertahan Stok']] as $p)
                <button type="button" wire:click="setStage('{{ $p[0] }}')"
                        class="px-4 py-2 rounded-full text-sm font-extrabold transition-all {{ $stage === $p[0] ? 'bg-brand-600 text-signal-300 shadow-sm shadow-brand-900/25' : 'bg-ice-100 text-brand-800 hover:bg-ice-200' }}">
                    {{ $p[1] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- ===== QUEUE ===== --}}
    <div wire:loading.class="opacity-40 pointer-events-none" class="space-y-5 transition-opacity duration-200">
        @forelse($queue as $q)
            @if(($q['kind'] ?? 'order') === 'rework')
                {{-- CABANG-FULL v1 : bentuk identik kartu induk, beda hanya catatan batch/siklus --}}
                @php
                    $rwButuh = (bool) ($q['butuh_bahan'] ?? false);
                    $rwQc = (bool) ($q['rw_qc'] ?? false);
                    $rwSm = $rwButuh
                        ? ['Perlu Bahan Ulang', 'bg-amber-100 text-amber-800', 'alert']
                        : ($rwQc
                            ? ['Menunggu Pemeriksaan QC', 'bg-signal-100 text-signal-700', 'shield']
                            : ['Sedang Dicetak · Ulang', 'bg-brand-300 text-brand-950', 'printer']);
                    $rwDl = $q['days_left'] ?? null;
                    $rwDlTone = is_null($rwDl) ? 'bg-ice-100 text-gray-500'
                        : ($rwDl < 0 ? 'bg-red-100 text-red-700' : ($rwDl <= 2 ? 'bg-amber-100 text-amber-800' : 'bg-ice-100 text-brand-800'));
                    $rwDlText = is_null($rwDl) ? 'Tanpa deadline' : ($rwDl < 0 ? 'Terlambat ' . abs($rwDl) . ' hari' : ($rwDl === 0 ? 'Jatuh tempo hari ini' : $rwDl . ' hari lagi'));
                    $rwQty = rtrim(rtrim(number_format((float) $q['qty'], 4, '.', ''), '0'), '.') ?: '0';
                @endphp

                <article data-pq-branch="1" class="relative overflow-hidden rounded-[2rem] bg-white border shadow-sm pq-rise {{ $rwButuh ? 'border-amber-200' : 'border-ice-200' }}">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 {{ $rwButuh ? 'bg-gradient-to-b from-amber-500 to-amber-300' : ($rwQc ? 'bg-gradient-to-b from-signal-400 to-brand-500' : 'bg-gradient-to-b from-brand-500 to-brand-700 pq-flow') }}"></div>

                    {{-- Header --}}
                    <div class="pl-6 sm:pl-8 pr-5 sm:pr-7 pt-5 pb-4 border-b border-ice-200 {{ $rwButuh ? 'bg-amber-50/50' : 'bg-ice-50/60' }}">
                        <div class="flex flex-col xl:flex-row xl:items-start justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-extrabold text-brand-950 tracking-tight">{{ $q['invoice'] }}</h2>
                                    <button type="button" onclick="copyText('{{ $q['invoice'] }}', this)" title="Salin nomor invoice"
                                            class="w-7 h-7 flex items-center justify-center rounded-lg text-brand-500 hover:bg-brand-600 hover:text-signal-300 transition-colors">
                                        {!! $pic('copy', 'w-3.5 h-3.5') !!}
                                    </button>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-full {{ $rwSm[1] }}">
                                        {!! $pic($rwSm[2], 'w-3.5 h-3.5') !!} {{ $rwSm[0] }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-extrabold rounded-full bg-brand-950 text-signal-300 font-mono" title="{{ $q['code'] }}">
                                        {!! $pic('printer', 'w-3.5 h-3.5') !!} {{ $q['short_code'] }}
                                    </span>
                                    @if(($q['priority'] ?? 'normal') === 'high')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-extrabold rounded-full bg-amber-400 text-brand-950">
                                            {!! $pic('flag', 'w-3.5 h-3.5') !!} Prioritas Tinggi
                                        </span>
                                    @endif
                                    @if(($q['incidents'] ?? 0) > 0)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800">
                                            {!! $pic('note', 'w-3.5 h-3.5') !!} {{ $q['incidents'] }} kendala
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-gray-500">
                                    <span class="inline-flex items-center gap-2 min-w-0">
                                        @if(!empty($q['user']))
                                            <x-avatar :user="$q['user']" size="xs" shape="rounded-lg" />
                                        @endif
                                        <b class="text-brand-900 truncate max-w-[12rem]">{{ $q['customer'] }}</b>
                                    </span>
                                    @if(!empty($q['phone']))
                                        <span class="inline-flex items-center gap-1.5 tabular-nums">{!! $pic('phone', 'w-3.5 h-3.5') !!} {{ $q['phone'] }}</span>
                                    @endif
                                    <span class="inline-flex items-center gap-1.5">{!! $pic('clock', 'w-3.5 h-3.5') !!} {{ $q['created'] ?? '·' }}</span>
                                    <span class="inline-flex items-center gap-1.5">{!! $pic('truck', 'w-3.5 h-3.5') !!} {{ ['pickup' => 'Ambil di Toko', 'regular' => 'Kirim Reguler', 'instant' => 'Kirim Instant'][$q['shipping'] ?? 'pickup'] ?? ($q['shipping'] ?? 'pickup') }}</span>
                                </div>
                            </div>

                            <div class="shrink-0 flex flex-col items-start xl:items-end gap-2">
                                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-sm font-extrabold {{ $rwDlTone }}">
                                    {!! $pic('clock', 'w-4 h-4') !!} {{ $rwDlText }}
                                </span>
                                @if(!empty($q['deadline']))
                                    <span class="text-xs text-gray-400 tabular-nums">Target: {{ $q['deadline'] }}</span>
                                @endif
                                <span class="inline-flex items-center gap-1.5 text-xs font-extrabold {{ $rwButuh ? 'text-amber-800' : 'text-brand-800' }}">
                                    <span class="text-lg tabular-nums">{{ $rwQty }}</span> unit diulang
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Catatan cabang: satu-satunya pembeda dari kartu induk --}}
                    <div class="pl-6 sm:pl-8 pr-5 sm:pr-7 py-2.5 border-b border-ice-200 {{ $rwButuh ? 'bg-amber-50/70' : 'bg-brand-50/60' }} flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                        <span class="font-mono font-bold text-brand-800 break-all">{{ $q['batch_number'] }}</span>
                        <span class="font-semibold text-gray-500">Siklus ulang {{ $q['cycle'] }} · akan diperiksa sebagai QC{{ $q['next_cycle'] }}</span>
                        @if(!$rwButuh)
                            <span class="font-semibold {{ $rwQc ? 'text-signal-700' : 'text-brand-700' }}">{{ $rwQc ? 'Cetak ulang selesai · batch menunggu pemeriksaan QC. Tekan Cek QC untuk membuka form.' : 'Bahan sudah diambil · selesaikan cetak, lalu kirim ke QC.' }}</span>
                        @endif
                    </div>

                    {{-- Item: tabel desktop --}}
                    <div class="hidden lg:block pl-6 sm:pl-8 pr-5 sm:pr-7 py-4">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-gray-400 border-b border-ice-200">
                                    <th class="py-2 text-left">Layanan</th>
                                    <th class="py-2 text-left">Bahan</th>
                                    <th class="py-2 text-left">Ukuran</th>
                                    <th class="py-2 text-right">Qty</th>
                                    <th class="py-2 text-right">Luas</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(($q['items'] ?? []) as $it)
                                    <tr class="border-b border-gray-50">
                                        <td class="py-2.5 font-bold text-brand-950">{{ $it['service'] }}</td>
                                        <td class="py-2.5 text-gray-500">{{ $it['material'] }}</td>
                                        <td class="py-2.5 text-gray-500">{{ $it['size'] }}</td>
                                        <td class="py-2.5 text-right font-extrabold text-brand-950 tabular-nums">{{ rtrim(rtrim(number_format((float) $it['quantity'], 4, '.', ''), '0'), '.') ?: '0' }}</td>
                                        <td class="py-2.5 text-right text-gray-500 tabular-nums">{{ number_format((float) ($it['area'] ?? 0), 2, ',', '.') }} m²</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Item: kartu mobile --}}
                    <div class="lg:hidden pl-6 pr-5 py-4 space-y-3">
                        @foreach(($q['items'] ?? []) as $it)
                            <div class="rounded-2xl border border-ice-200 bg-ice-50/60 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-extrabold text-brand-950">{{ $it['service'] }}</p>
                                        <p class="mt-0.5 text-sm text-gray-500">{{ $it['material'] }} • {{ $it['size'] }}</p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-lg font-extrabold text-brand-950 tabular-nums">{{ rtrim(rtrim(number_format((float) $it['quantity'], 4, '.', ''), '0'), '.') ?: '0' }}</p>
                                        <p class="text-[10px] font-bold text-gray-400 tabular-nums">{{ number_format((float) ($it['area'] ?? 0), 2, ',', '.') }} m²</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($rwButuh && !empty($q['bahan_kurang']))
                        <div class="mx-6 sm:mx-8 mb-4 rounded-xl bg-white border border-amber-300 px-4 py-3">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Bahan yang perlu diambil</p>
                            <ul class="mt-1 space-y-0.5">
                                @foreach($q['bahan_kurang'] as $bk)
                                    <li class="text-sm font-semibold text-brand-900">{{ $bk }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Aksi --}}
                    <div class="pl-6 sm:pl-8 pr-5 sm:pr-7 py-4 border-t border-ice-200 bg-ice-50/60 flex flex-wrap items-center justify-end gap-2.5">
                        <span class="mr-auto font-mono text-[10px] text-gray-400 break-all">{{ $q['code'] }}</span>
                        <a href="{{ route('admin.orders.show', $q['id']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-ice-300 text-brand-800 text-sm font-bold hover:bg-ice-100 transition-colors">
                            {!! $pic('eye', 'w-4 h-4') !!} Lihat pesanan induk
                        </a>
                        @if($rwButuh)
                            <button type="button" x-on:click="pqConfirm('Ambil bahan untuk cetak ulang batch ini?', 'confirmRework', [{{ $q['batch_id'] }}])"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 text-white text-sm font-extrabold hover:bg-amber-600 shadow-md shadow-amber-500/25 transition-all">
                                <span wire:loading.remove wire:target="confirmRework({{ $q['batch_id'] }})">{!! $pic('printer', 'w-4 h-4') !!} Ambil Bahan Ulang</span>
                                <span wire:loading wire:target="confirmRework({{ $q['batch_id'] }})">Memproses...</span>
                            </button>
                        @elseif($rwQc)
                            <button type="button" wire:click="cekQc({{ $q['id'] }})"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border-2 border-signal-400 text-signal-700 text-sm font-extrabold hover:bg-signal-100 shadow-md shadow-signal-400/20 transition-all">
                                <span wire:loading.remove wire:target="cekQc({{ $q['id'] }})">{!! $pic('shield', 'w-4 h-4') !!} Cek QC</span>
                                <span wire:loading wire:target="cekQc({{ $q['id'] }})">Memproses...</span>
                            </button>
                        @else
                            <button type="button" wire:click="sendReworkToQc({{ $q['batch_id'] }})"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 text-signal-300 text-sm font-extrabold hover:bg-brand-700 shadow-md shadow-brand-900/25 transition-all">
                                <span wire:loading.remove wire:target="sendReworkToQc({{ $q['batch_id'] }})">{!! $pic('printer', 'w-4 h-4') !!} Cetak Ulang Selesai → QC</span>
                                <span wire:loading wire:target="sendReworkToQc({{ $q['batch_id'] }})">Memproses...</span>
                            </button>
                        @endif
                    </div>
                </article>
            @else
            @php
                $sm = $stageMeta[$q['stage']] ?? ['Antrian', 'bg-ice-200 text-brand-800', 'box'];
                $dl = $q['days_left'];
                $dlTone = is_null($dl) ? 'bg-ice-100 text-gray-500'
                    : ($dl < 0 ? 'bg-red-100 text-red-700' : ($dl <= 2 ? 'bg-amber-100 text-amber-800' : 'bg-ice-100 text-brand-800'));
                $dlText = is_null($dl) ? 'Tanpa deadline' : ($dl < 0 ? 'Terlambat ' . abs($dl) . ' hari' : ($dl === 0 ? 'Jatuh tempo hari ini' : $dl . ' hari lagi'));
                $isBlocked = $q['blocked'] && $q['stage'] === 'awaiting';
            @endphp

            <article class="relative overflow-hidden rounded-[2rem] bg-white border shadow-sm pq-rise {{ $isBlocked ? 'border-red-200' : 'border-ice-200' }}">
                <div class="absolute left-0 top-0 bottom-0 w-1.5 {{ $isBlocked ? 'bg-gradient-to-b from-red-500 to-red-300' : ($q['stage'] === 'processing' ? 'bg-gradient-to-b from-brand-500 to-brand-700 pq-flow' : 'bg-gradient-to-b from-signal-400 to-brand-500') }}"></div>

                {{-- Header --}}
                <div class="pl-6 sm:pl-8 pr-5 sm:pr-7 pt-5 pb-4 border-b border-ice-200 {{ $isBlocked ? 'bg-red-50/50' : 'bg-ice-50/60' }}">
                    <div class="flex flex-col xl:flex-row xl:items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-extrabold text-brand-950 tracking-tight">{{ $q['invoice'] }}</h2>
                                <button type="button" onclick="copyText('{{ $q['invoice'] }}', this)" title="Salin nomor invoice"
                                        class="w-7 h-7 flex items-center justify-center rounded-lg text-brand-500 hover:bg-brand-600 hover:text-signal-300 transition-colors">
                                    {!! $pic('copy', 'w-3.5 h-3.5') !!}
                                </button>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-full {{ $sm[1] }}">
                                    {!! $pic($sm[2], 'w-3.5 h-3.5') !!} {{ $sm[0] }}
                                </span>
                                @if($isBlocked)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-extrabold rounded-full bg-red-600 text-white pq-live">
                                        {!! $pic('alert', 'w-3.5 h-3.5') !!} Stok Kurang
                                    </span>
                                @endif
                                @if($q['priority'] === 'high')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-extrabold rounded-full bg-amber-400 text-brand-950">
                                        {!! $pic('flag', 'w-3.5 h-3.5') !!} Prioritas Tinggi
                                    </span>
                                @endif
                                @if($q['incidents'] > 0)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800">
                                        {!! $pic('note', 'w-3.5 h-3.5') !!} {{ $q['incidents'] }} kendala
                                    </span>
                                @endif
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-gray-500">
                                <span class="inline-flex items-center gap-2 min-w-0">
                                    <x-avatar :user="$q['user']" size="xs" shape="rounded-lg" />
                                    <b class="text-brand-900 truncate max-w-[12rem]">{{ $q['customer'] }}</b>
                                </span>
                                @if($q['phone'])
                                    <span class="inline-flex items-center gap-1.5 tabular-nums">{!! $pic('phone', 'w-3.5 h-3.5') !!} {{ $q['phone'] }}</span>
                                @endif
                                <span class="inline-flex items-center gap-1.5">{!! $pic('clock', 'w-3.5 h-3.5') !!} {{ $q['created'] }}</span>
                                <span class="inline-flex items-center gap-1.5">{!! $pic('truck', 'w-3.5 h-3.5') !!} {{ ['pickup' => 'Ambil di Toko', 'regular' => 'Kirim Reguler', 'instant' => 'Kirim Instant'][$q['shipping']] ?? $q['shipping'] }}</span>
                            </div>
                        </div>

                        <div class="shrink-0 flex flex-col items-start xl:items-end gap-2">
                            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-sm font-extrabold {{ $dlTone }}">
                                {!! $pic('clock', 'w-4 h-4') !!} {{ $dlText }}
                            </span>
                            @if($q['deadline'])
                                <span class="text-xs text-gray-400 tabular-nums">Target: {{ $q['deadline'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Item: tabel desktop --}}
                <div class="hidden lg:block pl-6 sm:pl-8 pr-5 sm:pr-7 py-4">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-[10px] uppercase tracking-wider text-gray-400">
                                <th class="py-2 font-bold">Item / Spesifikasi &amp; SLA</th>
                                <th class="py-2 font-bold text-right w-28">Butuh</th>
                                <th class="py-2 font-bold text-right w-44">Stok Gudang</th>
                                <th class="py-2 font-bold text-right w-32">Ketersediaan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ice-100">
                            @foreach($q['items'] as $it)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <p class="text-base font-extrabold text-brand-950">{{ $it['service'] }}</p>
                                        <p class="mt-0.5 text-sm text-gray-500">{{ $it['material'] }} • {{ $it['size'] }} • Qty {{ $it['quantity'] }}</p>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $it['sla_mult'] > 1 ? 'bg-red-100 text-red-700' : 'bg-signal-100 text-signal-700' }}">
                                                {!! $pic($it['sla_mult'] > 1 ? 'bolt' : 'clock', 'w-3 h-3') !!}
                                                {{ $it['sla_name'] }} · {{ $it['sla_days'] }} hari · ×{{ rtrim(rtrim(number_format($it['sla_mult'], 2, '.', ''), '0'), '.') }}
                                            </span>
                                            @if($it['notes'])
                                                <span class="inline-flex items-center gap-1.5 text-[11px] text-gray-500 max-w-[22rem] truncate" title="{{ $it['notes'] }}">
                                                    {!! $pic('note', 'w-3 h-3') !!} {{ $it['notes'] }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 text-right">
                                        <p class="text-base font-extrabold text-brand-700 tabular-nums">{{ number_format($it['need'], 2) }}</p>
                                        <p class="text-[11px] text-gray-400">{{ $it['unit'] }}</p>
                                    </td>
                                    <td class="py-3 text-right">
                                        <p class="text-xs text-gray-500 tabular-nums">Total {{ number_format($it['stock'], 2) }}</p>
                                        <p class="text-xs text-amber-600 tabular-nums">Reserve {{ number_format($it['reserved'], 2) }}</p>
                                        <p class="text-sm font-extrabold tabular-nums {{ $it['net'] <= 0 ? 'text-red-600' : 'text-brand-800' }}">Sisa {{ number_format($it['net'], 2) }}</p>
                                    </td>
                                    <td class="py-3 text-right">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-extrabold rounded-full {{ $it['short'] ? 'bg-red-100 text-red-700' : 'bg-signal-100 text-signal-700' }}">
                                            {!! $pic($it['short'] ? 'alert' : 'check', 'w-3.5 h-3.5') !!} {{ $it['short'] ? 'Kurang' : 'Aman' }}
                                        </span>
                                        <div class="mt-2 ml-auto w-24 h-1.5 rounded-full bg-ice-200 overflow-hidden">
                                            <div class="h-full rounded-full {{ $it['short'] ? 'bg-red-500' : 'bg-brand-600' }}" style="width: {{ max(4, $it['ratio']) }}%"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Item: kartu mobile --}}
                <div class="lg:hidden pl-6 pr-5 py-4 space-y-3">
                    @foreach($q['items'] as $it)
                        <div class="rounded-2xl border border-ice-200 bg-ice-50/60 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-base font-extrabold text-brand-950">{{ $it['service'] }}</p>
                                    <p class="mt-0.5 text-sm text-gray-500">{{ $it['material'] }} • {{ $it['size'] }} • Qty {{ $it['quantity'] }}</p>
                                </div>
                                <span class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-extrabold rounded-full {{ $it['short'] ? 'bg-red-100 text-red-700' : 'bg-signal-100 text-signal-700' }}">
                                    {!! $pic($it['short'] ? 'alert' : 'check', 'w-3 h-3') !!} {{ $it['short'] ? 'Kurang' : 'Aman' }}
                                </span>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Butuh</p>
                                    <p class="font-extrabold text-brand-700 tabular-nums">{{ number_format($it['need'], 2) }} {{ $it['unit'] }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Sisa Gudang</p>
                                    <p class="font-extrabold tabular-nums {{ $it['net'] <= 0 ? 'text-red-600' : 'text-brand-800' }}">{{ number_format($it['net'], 2) }} {{ $it['unit'] }}</p>
                                </div>
                            </div>
                            <div class="mt-3 h-1.5 rounded-full bg-ice-200 overflow-hidden">
                                <div class="h-full rounded-full {{ $it['short'] ? 'bg-red-500' : 'bg-brand-600' }}" style="width: {{ max(4, $it['ratio']) }}%"></div>
                            </div>
                            <span class="mt-3 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $it['sla_mult'] > 1 ? 'bg-red-100 text-red-700' : 'bg-signal-100 text-signal-700' }}">
                                {!! $pic($it['sla_mult'] > 1 ? 'bolt' : 'clock', 'w-3 h-3') !!} {{ $it['sla_name'] }} · {{ $it['sla_days'] }} hari
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Kartu QC: lolos vs pengerjaan ulang --}}
                @if(($q['kirim_total'] ?? 0) > 0)
                    <div class="pl-6 sm:pl-8 pr-5 sm:pr-7 pb-3">
                        <div class="rounded-xl bg-ice-100 border border-ice-300 px-4 py-2.5">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px]">
                                <span class="font-extrabold uppercase tracking-wider text-brand-700">Terkirim</span>
                                <span class="font-extrabold tabular-nums text-brand-950">{{ rtrim(rtrim(number_format($q['kirim_total'], 4, '.', ''), '0'), '.') }} dari {{ rtrim(rtrim(number_format($q['batch_total'], 4, '.', ''), '0'), '.') }} unit</span>
                                @foreach($q['kirim_strip'] as $d)
                                    <span class="font-mono text-brand-800">{{ $d['kode'] }} · {{ rtrim(rtrim(number_format($d['qty'], 4, '.', ''), '0'), '.') }} · {{ $d['tgl'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                @if(!empty($q['qc_cards']))
                    <div class="pl-6 sm:pl-8 pr-5 sm:pr-7 pb-4 grid grid-cols-1 lg:grid-cols-2 gap-3">
                        @foreach($q['qc_cards'] as $qc)
                            @foreach($qc['cards'] as $cd)
                                @php
                                    $tone = [
                                        'pass'     => ['border-signal-400 bg-signal-100/60', 'text-signal-700', 'Lolos QC · siap kirim', 'text-brand-950'],
                                        'rework'   => ['border-amber-300 bg-amber-50', 'text-amber-700', 'Pengerjaan ulang · perlu bahan', 'text-amber-800'],
                                        'printing' => ['border-brand-400 bg-brand-600/10', 'text-brand-700', 'Sedang dicetak · ulang', 'text-brand-950'],
                                    ][$cd['kind']] ?? ['border-ice-300 bg-ice-50', 'text-gray-600', 'Batch', 'text-brand-950'];
                                    $pendek = $qc['batch_number'] . ' · QC' . $cd['cycle'];
                                @endphp
                                <div class="rounded-2xl border-2 p-4 {{ $tone[0] }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider {{ $tone[1] }}">{{ $tone[2] }}</span>
                                        <span class="font-mono text-[11px] font-bold text-brand-800" title="{{ $cd['code'] }}">{{ $pendek }}</span>
                                    </div>
                                    <p class="mt-2 text-2xl font-extrabold tabular-nums {{ $tone[3] }}">
                                        {{ rtrim(rtrim(number_format($cd['qty'], 4, '.', ''), '0'), '.') ?: '0' }} <span class="text-sm font-bold">unit</span>
                                    </p>
                                    <p class="text-[11px] text-gray-500">Batch {{ $qc['batch_number'] }} · siklus {{ $cd['cycle'] }}</p>
                            
                                    @if($cd['kind'] === 'pass')
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-signal-100 border border-signal-400 text-brand-900 text-xs font-extrabold">{!! $pic('truck', 'w-3.5 h-3.5') !!} Menunggu konfirmasi di Siap Kirim</span>
                                            @if($qc['split'])
                                                <button type="button" wire:click="waitFull({{ $cd['batch_id'] }})"
                                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-ice-300 text-brand-800 text-xs font-extrabold hover:bg-ice-100">
                                                    {!! $pic('clock', 'w-3.5 h-3.5') !!} Tunggu penuh
                                                </button>
                                            @endif
                                        </div>
                                        @if($qc['split'])
                                            <p class="mt-2 text-[11px] font-semibold text-amber-700">Belum semua lolos QC. Kirim sekarang tercatat sebagai keputusan beralasan.</p>
                                        @endif
                                    @elseif($cd['kind'] === 'rework')
                                        <p class="mt-2 text-[11px] font-semibold text-amber-700">Bahan siklus ini belum diambil. Ambil bahan agar bisa dikerjakan.</p>
                                        <button type="button" x-on:click="pqConfirm('Ambil bahan untuk cetak ulang batch ini?', 'confirmRework', [{{ $cd['batch_id'] }}])"
                                                class="mt-2 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 text-white text-xs font-extrabold hover:bg-amber-600">
                                            {!! $pic('printer', 'w-3.5 h-3.5') !!} Ambil Bahan Ulang
                                        </button>
                                    @else
                                        <p class="mt-2 text-[11px] font-semibold text-brand-700">Bahan sudah diambil. Selesaikan cetak, lalu tekan Cek QC untuk memeriksa hasilnya.</p>
                                        <p class="mt-1 text-[10px] text-gray-500">Kode lengkap: <span class="font-mono">{{ $cd['code'] }}</span></p>
                                    @endif
                                </div>
                            @endforeach
                            @if($qc['merged_note'])
                                <p class="lg:col-span-2 text-[12px] font-bold text-brand-800">{{ $qc['merged_note'] }}</p>
                            @endif
                        @endforeach
                    </div>
                @endif

@if(!empty($q['cabang']) || !empty($q['qc_pending_list']))
<div class="pl-6 sm:pl-8 pr-5 sm:pr-7 pb-3 space-y-2">
    @if(!empty($q['cabang']))
    <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Sedang dicetak ulang</p>
        @foreach($q['cabang'] as $cb)
        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-sm font-semibold text-brand-900">
            <span>{{ rtrim(rtrim(number_format($cb['qty'], 4, '.', ''), '0'), '.') }} unit</span>
            <span class="font-mono text-xs px-2 py-0.5 rounded bg-amber-100 border border-amber-300">{{ $cb['short_code'] }}</span>
            <span class="text-[11px] font-bold uppercase {{ ($cb['state'] ?? '') === 'perlu bahan' ? 'text-amber-700' : 'text-brand-700' }}">{{ $cb['state'] ?? 'sedang cetak' }}</span>
            <button type="button" wire:click="gotoBranch('{{ $cb['short_code'] }}')" class="ml-auto inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-amber-500 text-white text-[11px] font-extrabold hover:bg-amber-600">{!! $pic('eye', 'w-3 h-3') !!} Cek kartu</button>
        </div>
        @endforeach
    </div>
    @endif
    @if(!empty($q['qc_pending_list']))
    <div class="rounded-xl bg-signal-100 border border-signal-400 px-4 py-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-[11px] font-extrabold uppercase tracking-wider text-brand-800">Menunggu pemeriksaan QC</p>
            
        </div>
        @foreach($q['qc_pending_list'] as $pl)
        <p class="mt-1.5 text-sm font-semibold text-brand-900">{{ rtrim(rtrim(number_format($pl['qty'], 4, '.', ''), '0'), '.') }} unit · <span class="font-mono text-xs">{{ $pl['code'] }}</span> · QC{{ $pl['cycle'] }} · cetak ulang selesai, siap diperiksa</p>
        @endforeach
        <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[10px] font-bold uppercase tracking-wide">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-brand-600 text-signal-300">{!! $pic('check', 'w-3 h-3') !!} Cetak ulang</span>
            <span class="text-brand-400">›</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-brand-600 text-signal-300">{!! $pic('check', 'w-3 h-3') !!} Kirim ke QC</span>
            <span class="text-brand-400">›</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-signal-400 text-brand-950 ring-2 ring-brand-600">{!! $pic('clock', 'w-3 h-3') !!} Periksa QC</span>
            <span class="text-brand-400">›</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white/70 text-brand-500 border border-ice-300">{!! $pic('truck', 'w-3 h-3') !!} Siap Kirim</span>
        </div>
    </div>
    @endif
</div>
@endif
                {{-- Aksi --}}
                <div class="pl-6 sm:pl-8 pr-5 sm:pr-7 py-4 border-t border-ice-200 bg-ice-50/60 flex flex-wrap items-center justify-end gap-2.5">
                    <a href="{{ route('admin.orders.show', $q['id']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-ice-300 text-brand-800 text-sm font-bold hover:bg-ice-100 transition-colors">
                        {!! $pic('eye', 'w-4 h-4') !!} Detail Pesanan
                    </a>
                    @if(in_array($q['stage'], ['processing','qc','shipping'], true))
                        <a href="{{ route('admin.spk', $q['id']) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-signal-400 text-brand-950 text-sm font-extrabold hover:bg-signal-500 transition-colors">
                            {!! $pic('printer', 'w-4 h-4') !!} Cetak SPK
                        </a>
                    @endif

                    <button type="button" wire:click="openIncident({{ $q['id'] }})"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-800 text-sm font-extrabold hover:bg-amber-100 transition-colors">
                        {!! $pic('alert', 'w-4 h-4') !!} Lapor Kendala
                    </button>

                    @if($q['stage'] === 'awaiting')
                         @if($isBlocked)
                            @if(($q['incoming_count'] ?? 0) > 0)
                                <a href="{{ route('admin.goods-receipt', ['pr_id' => $q['incoming'][0]['pr_id']]) }}"
                                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-signal-400 text-brand-950 text-sm font-extrabold hover:bg-signal-500 shadow-md shadow-signal-400/25 transition-all">
                                    {!! $pic('truck', 'w-4 h-4') !!} Terima Barang · {{ $q['incoming'][0]['number'] }}
                                </a>
                                <span class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-100 border border-amber-300 text-amber-800 text-sm font-extrabold">
                                    {!! $pic('clock', 'w-4 h-4') !!} Menunggu kedatangan bahan
                                </span>
                            @else
                                <a href="{{ route('admin.production.requests', ['order' => $q['id']]) }}"
                                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-600 text-white text-sm font-extrabold hover:bg-red-700 shadow-md shadow-red-500/25 transition-all">
                                    {!! $pic('cart', 'w-4 h-4') !!} Ajukan PR Bahan Ini
                                </a>
                                <button type="button" disabled
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-ice-200 text-gray-400 text-sm font-extrabold cursor-not-allowed">
                                    {!! $pic('check', 'w-4 h-4') !!} Tertahan - Stok Kurang
                                </button>
                            @endif
                        @else
                            <button type="button" x-on:click="pqConfirm('Ambil bahan dari gudang dan mulai cetak pesanan ini?', 'confirmPrint', [{{ $q['id'] }}])"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 text-signal-300 text-sm font-extrabold hover:bg-brand-700 shadow-md shadow-brand-900/25 transition-all disabled:opacity-60"
                                    wire:loading.attr="disabled" wire:target="confirmPrint({{ $q['id'] }})">
                                <span wire:loading.remove wire:target="confirmPrint({{ $q['id'] }})" class="inline-flex items-center gap-2">{!! $pic('printer', 'w-4 h-4') !!} Konfirmasi Ambil Bahan &amp; Cetak</span>
                                <span wire:loading wire:target="confirmPrint({{ $q['id'] }})">Memproses...</span>
                            </button>
                        @endif
                    @elseif($q['stage'] === 'processing')
                        <button type="button" x-on:click="pqConfirm('Cetak selesai? Kirim pesanan ini ke Quality Control.', 'sendToQc', [{{ $q['id'] }}])"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 text-signal-300 text-sm font-extrabold hover:bg-brand-700 shadow-md shadow-brand-900/25 transition-all disabled:opacity-60"
                                wire:loading.attr="disabled" wire:target="sendToQc({{ $q['id'] }})">
                            <span wire:loading.remove wire:target="sendToQc({{ $q['id'] }})" class="inline-flex items-center gap-2">{!! $pic('shield', 'w-4 h-4') !!} Cetak Selesai → QC</span>
                            <span wire:loading wire:target="sendToQc({{ $q['id'] }})">Memproses...</span>
                        </button>
                    @elseif($q['stage'] === 'qc')
                        @if(!empty($q['siap_lulus']))
                            <button type="button" x-on:click="pqConfirm('Semua unit sudah lulus QC. Tandai siap kirim / diambil?', 'passQc', [{{ $q['id'] }}])" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-signal-400 text-brand-950 text-sm font-extrabold hover:bg-signal-500 shadow-md shadow-brand-900/25 transition-all">
                                {!! $pic('truck', 'w-4 h-4') !!} Lulus QC · Siap Kirim
                            </button>
                        @else
                            <button type="button" wire:click="cekQc({{ $q['id'] }})" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border-2 border-brand-600 text-brand-800 text-sm font-extrabold hover:bg-brand-50 transition-all">
                                {!! $pic('shield', 'w-4 h-4') !!} Cek QC
                            </button>
                        @endif
                    @elseif($q['stage'] === 'shipping')
                        <span class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-signal-100 border border-signal-400 text-brand-900 text-sm font-extrabold">
                            {!! $pic('truck', 'w-4 h-4') !!} Siap dikirim / diambil
                        </span>
                        <button type="button" wire:click="openReadyShip({{ $q['id'] }})" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 text-signal-300 text-sm font-extrabold hover:bg-brand-700 shadow-md shadow-brand-900/25 transition-all">
                            {!! $pic('truck', 'w-4 h-4') !!} Konfirmasi Kirim / Pickup
                        </button>
                    @endif
                </div>
            </article>
            @endif
        @empty
            <div class="forest-hero relative overflow-hidden rounded-[2rem] p-14 text-center text-white pq-rise">
                <div class="forest-dots absolute inset-0 opacity-45"></div>
                <div class="absolute -top-20 -right-16 w-64 h-64 rounded-full bg-signal-400/10 blur-3xl"></div>
                <div class="relative z-10">
                    <span class="inline-flex w-20 h-20 rounded-full bg-white/5 border border-signal-400/30 text-signal-300 items-center justify-center mx-auto">{!! $pic('check', 'w-9 h-9') !!}</span>
                    <p class="mt-6 text-2xl font-extrabold">{{ $hasFilter ? 'Tidak ada antrian yang cocok' : 'Antrian produksi bersih' }}</p>
                    <p class="mt-2 text-base text-emerald-100/70">{{ $hasFilter ? 'Coba ubah kata kunci atau saringan tahap.' : 'Semua pesanan sudah diproses. Tidak ada pekerjaan tertunda.' }}</p>
                    @if($hasFilter)
                        <button type="button" wire:click="clearFilters" class="mt-7 inline-flex items-center gap-2 px-6 py-3 rounded-full bg-signal-400 text-brand-950 text-base font-extrabold hover:bg-signal-500 transition-colors">
                            {!! $pic('undo', 'w-4 h-4') !!} Reset Saringan
                        </button>
                    @endif
                </div>
            </div>
        @endforelse
    </div>

        {{-- ===== MODAL KONFIRMASI SIAP KIRIM ===== --}}
    @if($readyOrderId)
        <div class="fixed inset-0 z-[85] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-950/60 backdrop-blur-sm">
            <div class="w-full sm:max-w-lg bg-ice-50 rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden">
                <div class="forest-hero relative overflow-hidden px-6 py-5 flex items-start justify-between gap-4">
                    <div class="forest-dots absolute inset-0 opacity-40"></div>
                    <div class="relative z-10 min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-signal-300">UC-24 · Konfirmasi Siap Kirim</p>
                        <h3 class="mt-1 text-xl font-extrabold text-white tracking-tight">Cek Admin: Kirim atau Pickup</h3>
                        <p class="mt-1 text-sm text-emerald-100/75">Pesanan lulus QC menumpuk di Siap Kirim. Tentukan metode & jadwal sebelum ditandai diterima.</p>
                    </div>
                    <button type="button" wire:click="closeReadyShip" class="relative z-10 shrink-0 w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 text-white hover:bg-white/20">{!! $pic('x', 'w-5 h-5') !!}</button>
                </div>
                <form wire:submit="submitReadyShip" class="p-6 space-y-4">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Metode</label>
                        <select wire:model.live="readyMethod" class="w-full px-3 py-2 text-sm font-bold border border-ice-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25">
                            <option value="kirim">Kirim sesuai antrian (delivery)</option>
                            <option value="pickup">Diambil pelanggan sesuai jadwal janji</option>
                        </select>
                        @error('readyMethod') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Jadwal / antrian {{ $readyMethod === 'pickup' ? '(wajib)' : '(opsional)' }}</label>
                        <input type="text" wire:model="readySchedule" placeholder="Contoh: pickup Sabtu 10:00 / antrian kirim #3" class="w-full px-3 py-2 text-sm border border-ice-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25">
                        @error('readySchedule') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Catatan (opsional)</label>
                        <textarea wire:model="readyNote" rows="2" maxlength="500" class="w-full px-3 py-2 text-sm border border-ice-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25"></textarea>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-2xl bg-brand-600 text-signal-300 text-base font-extrabold hover:bg-brand-700 disabled:opacity-60" wire:loading.attr="disabled" wire:target="submitReadyShip">
                            <span wire:loading.remove wire:target="submitReadyShip">{!! $pic('truck', 'w-5 h-5') !!} Konfirmasi & Tandai Diterima</span>
                            <span wire:loading wire:target="submitReadyShip">Memproses...</span>
                        </button>
                        <button type="button" wire:click="closeReadyShip" class="px-5 py-3.5 rounded-2xl bg-ice-200 text-brand-800 text-base font-bold hover:bg-ice-300">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
{{-- ===== MODAL KENDALA ===== --}}
    @if($incidentOrderId)
        <div class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-950/60 backdrop-blur-sm" wire:click.self="closeIncident">
            <div class="w-full sm:max-w-lg bg-ice-50 rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden">
                <div class="forest-hero relative overflow-hidden px-6 py-5 flex items-start justify-between gap-4">
                    <div class="forest-dots absolute inset-0 opacity-40"></div>
                    <div class="relative z-10 min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-signal-300">Laporan Produksi</p>
                        <h3 class="mt-1 text-xl font-extrabold text-white tracking-tight">Lapor Kendala</h3>
                    </div>
                    <button type="button" wire:click="closeIncident" class="relative z-10 shrink-0 w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 text-white hover:bg-white/20 transition-colors">{!! $pic('x', 'w-5 h-5') !!}</button>
                </div>

                <form wire:submit="submitIncident" class="p-6 space-y-5">
                    <div>
                        <label class="block text-base font-extrabold text-brand-950 mb-2">Jenis Kendala</label>
                        <select wire:model="incidentReason" class="pq-select w-full pl-4 pr-10 py-3.5 text-base border border-ice-300 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 cursor-pointer">
                            @foreach($reasons as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-base font-extrabold text-brand-950 mb-2">Detail Kendala</label>
                        <textarea wire:model="incidentNote" rows="4" maxlength="500"
                                  placeholder="Contoh: Flexi China 280gr sisa 100 m², butuh 1.000 m². Sudah ajukan PR ke supplier."
                                  class="pq-scroll w-full px-4 py-3.5 text-base leading-relaxed border border-ice-300 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 resize-y @error('incidentNote') border-red-400 bg-red-50 @enderror"></textarea>
                        @error('incidentNote') <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-2 text-sm text-gray-400">Pesanan akan ditandai prioritas tinggi dan catatan ini tersimpan di riwayat pesanan.</p>
                    </div>
                    <p class="text-xs text-gray-500">Lulus = simpan sesuai kolom Lulus (penuh bila kolom = Diperiksa). Tidak Lulus = semua sisa jadi cacat &amp; cetak ulang; catatan wajib.</p>
            <div class="flex flex-wrap gap-2.5">
                        <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-2xl bg-brand-600 text-white text-base font-extrabold hover:bg-brand-700 transition-colors disabled:opacity-60" wire:loading.attr="disabled" wire:target="submitIncident">
                            <span wire:loading.remove wire:target="submitIncident" class="inline-flex items-center gap-2">{!! $pic('flag', 'w-4 h-4') !!} Kirim Laporan</span>
                            <span wire:loading wire:target="submitIncident">Mengirim...</span>
                        </button>
                        <button type="button" wire:click="closeIncident" class="px-5 py-3.5 rounded-2xl bg-ice-200 text-brand-800 text-base font-bold hover:bg-ice-300 transition-colors">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@if($qcCrisisOrderId)
<div class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-950/60 backdrop-blur-sm">
    <div class="w-full sm:max-w-lg max-h-[90vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl bg-ice-50 shadow-2xl">
        <div class="forest-hero relative overflow-hidden px-6 py-5 flex items-start justify-between gap-4">
            <div class="forest-dots absolute inset-0 opacity-40"></div>
            <div class="relative z-10">
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-signal-300">Koreksi Krisis · UC-23</p>
                <h3 class="mt-1 text-xl font-extrabold text-white tracking-tight">Semua Unit Sudah Lulus QC</h3>
                <p class="mt-1 text-sm text-emerald-100/75">Tidak ada sisa unit untuk diperiksa. Bila ada masalah krisis, kembalikan sebagian unit lulus ke periksa ulang.</p>
            </div>
            <button type="button" wire:click="closeCrisis" class="relative z-10 shrink-0 w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 text-white hover:bg-white/20">{!! $pic('x', 'w-5 h-5') !!}</button>
        </div>
        <form wire:submit="submitQcCrisis" class="p-6 space-y-4">
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Batch</label>
                <select wire:model.live="qcCrisisBatchId" class="w-full px-3 py-2 text-sm font-bold border border-ice-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25">
                    @foreach($qcCrisisBatches as $cb)
                        <option value="{{ $cb['id'] }}">{{ $cb['batch_number'] }} · lulus {{ $cb['passed'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Unit dikembalikan ke periksa ulang</label>
                <input type="number" step="0.0001" min="0" wire:model.live="qcCrisisQty" class="w-full px-3 py-2 text-base font-extrabold tabular-nums border border-ice-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25">
                @error('qcCrisisQty') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Alasan krisis (wajib)</label>
                <textarea wire:model="qcCrisisReason" rows="3" maxlength="500" class="w-full px-3 py-2 text-sm border border-ice-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25"></textarea>
                @error('qcCrisisReason') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            @if(!in_array((string)(auth()->user()->role ?? ''), ['owner','super_admin'], true))
                <p class="text-xs font-semibold text-red-600">Hanya Owner / Super Admin yang dapat membuka koreksi krisis.</p>
            @endif
            <div class="flex flex-wrap gap-2.5">
                <button type="submit" @disabled(!in_array((string)(auth()->user()->role ?? ''), ['owner','super_admin'], true)) class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-2xl bg-red-600 text-white text-base font-extrabold hover:bg-red-700 transition-colors disabled:opacity-60">Buka Cek QC Ulang</button>
                <button type="button" wire:click="closeCrisis" class="px-5 py-3.5 rounded-2xl bg-ice-200 text-brand-800 text-base font-bold hover:bg-ice-300">Batal</button>
            </div>
        </form>
    </div>
</div>
@endif
    @if($qcOrderId)
<div class="fixed inset-0 z-[75] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-950/60 backdrop-blur-sm">
    <div class="w-full sm:max-w-2xl max-h-[90vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl bg-ice-50 shadow-2xl">
        <div class="forest-hero relative overflow-hidden px-6 py-5 flex items-start justify-between gap-4">
            <div class="forest-dots absolute inset-0 opacity-40"></div>
            <div class="relative z-10">
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-signal-300">UC-23 · Pemeriksaan Kualitas</p>
                <h3 class="mt-1 text-xl font-extrabold text-white tracking-tight">Periksa per Batch</h3>
                <p class="mt-1 text-sm text-emerald-100/75">Diperiksa = sisa unit yang belum lulus. Cacat memicu cetak ulang dengan reservasi waktu bayar asli.</p>
            </div>
            <button type="button" wire:click="closeQc" class="relative z-10 shrink-0 w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 text-white hover:bg-white/20">{!! $pic('x', 'w-5 h-5') !!}</button>
        </div>

        <form wire:submit="submitQc" class="p-6 space-y-4">
            @foreach($qcRows as $i => $r)
                <div class="rounded-2xl bg-white border border-ice-200 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-extrabold text-brand-950">{{ $r['batch_number'] }}</p>
                        <span class="px-2 py-0.5 rounded bg-ice-100 text-brand-700 text-[10px] font-extrabold uppercase">Siklus {{ $r['cycle'] }}</span>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Diperiksa</p>
                            <p class="mt-1 text-lg font-extrabold text-brand-950 tabular-nums">{{ $r['remaining'] }}</p>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Lulus</label>
                            <input type="number" step="0.0001" min="0" wire:model.live.debounce.250ms="qcRows.{{ $i }}.passed"
                                   class="w-full px-3 py-2 text-base font-extrabold tabular-nums border border-ice-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25">
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Cacat</p>
                            <p class="mt-1 text-lg font-extrabold tabular-nums {{ \App\Support\Decimal::isPos($r['defect']) ? 'text-red-600' : 'text-gray-300' }}">{{ $r['defect'] }}</p>
                        </div>
                    </div>
                    @error('qcRows.'.$i.'.passed') <p class="text-xs font-semibold text-red-600">{{ $message }}</p> @enderror

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Catatan QC {{ \App\Support\Decimal::isPos($r['defect']) ? '(wajib bila ada cacat)' : '(opsional)' }}</label>
                        <textarea wire:model="qcRows.{{ $i }}.notes" rows="2" maxlength="500"
                                  class="w-full px-3 py-2 text-sm border border-ice-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25"></textarea>
                        @error('qcRows.'.$i.'.notes') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endforeach

            <p class="text-xs text-gray-500">Lulus = simpan sesuai kolom Lulus (penuh bila kolom = Diperiksa). Tidak Lulus = semua sisa jadi cacat &amp; cetak ulang; catatan wajib.</p>
            <div class="flex flex-wrap gap-2.5">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-2xl bg-brand-600 text-signal-300 text-base font-extrabold hover:bg-brand-700 transition-colors disabled:opacity-60"
                        wire:loading.attr="disabled" wire:target="submitQc">
                    <span wire:loading.remove wire:target="submitQc">{!! $pic('shield', 'w-5 h-5') !!} Lulus</span>
                    <span wire:loading wire:target="submitQc">Menyimpan...</span>
                </button>
                <button type="button" wire:click="submitQcTidakLulus" class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-2xl bg-red-600 text-white text-base font-extrabold hover:bg-red-700 transition-colors disabled:opacity-60"
                        wire:loading.attr="disabled" wire:target="submitQcTidakLulus">
                    <span wire:loading.remove wire:target="submitQcTidakLulus">{!! $pic('alert', 'w-5 h-5') !!} Tidak Lulus / Cetak Ulang</span>
                    <span wire:loading wire:target="submitQcTidakLulus">Memproses...</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif
    @if($shipBatchId)
        <div class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-950/60 backdrop-blur-sm">
            <div class="w-full sm:max-w-lg bg-ice-50 rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden">
                <div class="forest-hero relative overflow-hidden px-6 py-5 flex items-start justify-between gap-4">
                    <div class="forest-dots absolute inset-0 opacity-40"></div>
                    <div class="relative z-10 min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-signal-300">UC-24 · Keputusan Pengiriman</p>
                        <h3 class="mt-1 text-xl font-extrabold text-white tracking-tight">Kirim Sebelum Penuh</h3>
                        <p class="mt-1 text-sm text-emerald-100/75">Sebagian lulus QC dikirim sekarang, sisa tetap pengerjaan ulang.</p>
                    </div>
                    <button type="button" wire:click="closeShipDecision" class="relative z-10 shrink-0 w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 text-white hover:bg-white/20">{!! $pic('x', 'w-5 h-5') !!}</button>
                </div>
                <form wire:submit="submitShipDecision" class="p-6 space-y-4">
                    <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-sm font-extrabold text-amber-800">
                        Jumlah dikirim: {{ $shipQty }} unit
                    </div>
                    <div>
                        <label class="block text-base font-extrabold text-brand-950 mb-2">Alasan keputusan <span class="text-red-500">*</span></label>
                        <textarea wire:model="shipReason" rows="3" maxlength="500"
                                  placeholder="Contoh: pelanggan butuh 7 buku untuk acara besok, 3 sisanya menyusul"
                                  class="pq-scroll w-full px-4 py-3 text-base border border-ice-300 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/25 resize-y @error('shipReason') border-red-400 bg-red-50 @enderror"></textarea>
                        @error('shipReason') <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-2 text-sm text-gray-400">Tercatat sebagai keputusan beralasan beserta kode pengiriman dan siklus QC.</p>
                    </div>
                    <p class="text-xs text-gray-500">Lulus = simpan sesuai kolom Lulus (penuh bila kolom = Diperiksa). Tidak Lulus = semua sisa jadi cacat &amp; cetak ulang; catatan wajib.</p>
            <div class="flex flex-wrap gap-2.5">
                        <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-2xl bg-brand-600 text-signal-300 text-base font-extrabold hover:bg-brand-700 disabled:opacity-60"
                                wire:loading.attr="disabled" wire:target="submitShipDecision">
                            <span wire:loading.remove wire:target="submitShipDecision" class="inline-flex items-center gap-2">{!! $pic('truck', 'w-4 h-4') !!} Kirim &amp; Catat Keputusan</span>
                            <span wire:loading wire:target="submitShipDecision">Memproses...</span>
                        </button>
                        <button type="button" wire:click="closeShipDecision" class="px-5 py-3.5 rounded-2xl bg-ice-200 text-brand-800 text-base font-bold hover:bg-ice-300">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
