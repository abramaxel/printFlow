<div class="w-full space-y-6">
    @if (session('sch_success'))
        <div class="rounded-2xl border border-brand-600/20 bg-brand-600/10 px-4 py-3 text-sm font-bold text-brand-950">{{ session('sch_success') }}</div>
    @endif
    @error('agreed') <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-bold text-red-700">{{ $message }}</div> @enderror

    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-brand-950">Jadwal &amp; Estimasi Produksi</h1>
        <p class="mt-2 text-base text-gray-500">Estimasi flat berbasis antrian. Prioritas hanya lewat kesepakatan — pesanan tersalip di-hold, deadline diperpanjang atas persetujuan pelanggan.</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ([['Antrian Aktif', $stats['active']], ['Total Hari Kerja', $stats['days']], ['Prioritas', $stats['priority']], ['On Hold', $stats['hold']]] as $c)
            <div class="rounded-2xl bg-white px-4 py-3 shadow-sm shadow-gray-200/60">
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-gray-400">{{ $c[0] }}</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-brand-950">{{ $c[1] }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-3xl bg-white shadow-sm shadow-gray-200/60 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-[10px] uppercase tracking-[0.16em] text-gray-400 border-b border-gray-100">
                    <th class="px-4 py-3">#</th><th class="px-4 py-3">Pesanan</th><th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Kerja</th><th class="px-4 py-3">Estimasi Selesai</th><th class="px-4 py-3">Deadline</th><th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $r)
                <tr class="border-b border-gray-50 {{ $r['hold'] ? 'opacity-60' : '' }}">
                    <td class="px-4 py-3 font-extrabold text-brand-600 tabular-nums">{{ $r['position'] }}</td>
                    <td class="px-4 py-3">
                        <p class="font-bold text-brand-950">{{ $r['invoice'] }}</p>
                        <p class="text-xs text-gray-500">{{ $r['customer'] }}</p>
                        @if ($r['priority']) <span class="mt-1 inline-block rounded-full bg-signal-400 px-2 py-0.5 text-[10px] font-extrabold text-brand-950">PRIORITAS</span> @endif
                        @if ($r['hold']) <span class="mt-1 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-extrabold text-amber-800" title="{{ $r['hold_reason'] }}">HOLD · KESEPAKATAN</span> @endif
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $r['status'] }}</td>
                    <td class="px-4 py-3 tabular-nums text-gray-700">{{ $r['days'] }} hr</td>
                    <td class="px-4 py-3 font-bold text-brand-950">{{ \Carbon\Carbon::parse($r['eta'])->translatedFormat('d M Y') }}</td>
                    <td class="px-4 py-3 {{ $r['late'] ? 'text-red-600 font-extrabold' : 'text-gray-500' }}">
                        {{ $r['deadline'] ? \Carbon\Carbon::parse($r['deadline'])->translatedFormat('d M Y') : '—' }}
                        @if ($r['late']) <span class="block text-[10px] text-red-500">perlu kesepakatan ulang</span> @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <button wire:click="openEta({{ $r['id'] }})" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-50">Ubah Estimasi</button>
                        @if (!$r['priority'])
                            <button wire:click="openPriority({{ $r['id'] }})" class="rounded-lg bg-signal-400 px-3 py-1.5 text-xs font-extrabold text-brand-950 hover:bg-signal-300">Didahulukan</button>
                        @endif
                        @if ($r['hold'])
                            <button wire:click="releaseHold({{ $r['id'] }})" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-100">Lepas Hold</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">Belum ada antrian aktif (paid / processing).</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- MODAL UBAH ESTIMASI --}}
    @if ($etaId)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-950/40 backdrop-blur-sm p-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 space-y-4 shadow-xl shadow-gray-300/50">
            <h2 class="text-lg font-extrabold text-brand-950">Ubah Estimasi Pengerjaan</h2>
            <div>
                <label class="text-xs font-bold text-gray-600">Perkiraan hari kerja</label>
                <input type="number" step="0.5" min="0.5" max="60" wire:model="etaDays" class="mt-1 w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-gray-900 focus:border-brand-500 focus:outline-none">
                @error('etaDays') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-bold text-gray-600">Alasan perubahan (wajib)</label>
                <textarea wire:model="etaNote" rows="2" class="mt-1 w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-gray-900 focus:border-brand-500 focus:outline-none"></textarea>
                @error('etaNote') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-start gap-2 text-xs text-gray-600">
                <input type="checkbox" wire:model="etaAgree" class="mt-0.5">
                Pelanggan sudah setuju deadline baru = estimasi selesai (tidak dihitung terlambat).
            </label>
            <div class="flex justify-end gap-2">
                <button wire:click="$set('etaId', null)" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-bold text-gray-700 hover:bg-gray-50">Batal</button>
                <button wire:click="saveEta" class="rounded-xl bg-signal-400 px-4 py-2 text-sm font-extrabold text-brand-950 hover:bg-signal-300">Simpan</button>
            </div>
        </div>
    </div>
    @endif

    {{-- MODAL PRIORITAS + KESEPAKATAN --}}
    @if ($prioId)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-950/40 backdrop-blur-sm p-4">
        <div class="w-full max-w-lg rounded-3xl bg-white p-6 space-y-4 shadow-xl shadow-gray-300/50 max-h-[85vh] overflow-y-auto">
            <h2 class="text-lg font-extrabold text-brand-950">Didahulukan — Dampak ke Antrian</h2>
            <p class="text-sm text-gray-600">Estimasi selesai order ini: <b class="text-brand-600">{{ $preview['target_eta'] ? \Carbon\Carbon::parse($preview['target_eta'])->translatedFormat('d M Y') : '—' }}</b></p>
            @forelse ($preview['affected'] as $a)
                <div class="rounded-xl border {{ $a['needs_agreement'] ? 'border-amber-300 bg-amber-50' : 'border-gray-100 bg-gray-50' }} px-4 py-3">
                    <p class="text-sm font-bold text-brand-950">{{ $a['invoice'] }} · {{ $a['customer'] }}</p>
                    <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($a['old_eta'])->translatedFormat('d M') }} → <b class="text-brand-950">{{ \Carbon\Carbon::parse($a['new_eta'])->translatedFormat('d M Y') }}</b></p>
                    @if ($a['needs_agreement'])
                        <label class="mt-2 flex items-start gap-2 text-xs text-amber-800">
                            <input type="checkbox" wire:model="agreed.{{ $a['id'] }}" class="mt-0.5">
                            Melewati deadline {{ \Carbon\Carbon::parse($a['deadline'])->translatedFormat('d M Y') }} — pelanggan sudah dihubungi &amp; setuju di-hold.
                        </label>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-400">Tidak ada pesanan yang terdampak. Aman didahulukan.</p>
            @endforelse
            <div>
                <label class="text-xs font-bold text-gray-600">Catatan kesepakatan (wajib)</label>
                <textarea wire:model="prioNote" rows="2" class="mt-1 w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-gray-900 focus:border-brand-500 focus:outline-none"></textarea>
                @error('prioNote') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2">
                <button wire:click="$set('prioId', null)" class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-bold text-gray-700 hover:bg-gray-50">Batal</button>
                <button wire:click="confirmPriority" class="rounded-xl bg-signal-400 px-4 py-2 text-sm font-extrabold text-brand-950 hover:bg-signal-300">Konfirmasi Prioritas</button>
            </div>
        </div>
    </div>
    @endif
</div>