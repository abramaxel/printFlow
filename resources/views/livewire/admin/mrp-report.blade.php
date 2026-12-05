<div class="w-full space-y-4">
    <div class="forest-hero relative overflow-hidden rounded-3xl text-white shadow-lg p-6 sm:p-8">
        <div class="forest-dots absolute inset-0 opacity-40"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Laporan MRP</h1>
                <p class="mt-1 text-emerald-100/75 text-sm">Kebutuhan & rencana pembelian bahan · proyeksi per {{ $generated_at->format('d M Y H:i') }}</p>
            </div>
            <a href="{{ route('admin.reports.mrp.pdf') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-signal-400 text-brand-950 font-extrabold hover:bg-signal-500 transition-colors">
                Unduh PDF
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        @foreach([
            ['Total bahan', $summary['total_bahan']],
            ['Kekurangan', $summary['kekurangan']],
            ['Perlu PR', $summary['perlu_pr']],
            ['Est. biaya', 'Rp ' . number_format($summary['est_biaya'], 0, ',', '.')],
            ['Pesan tindakan', $summary['ada_pesan']],
        ] as $c)
            <div class="rounded-2xl bg-white border border-ice-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ $c[0] }}</p>
                <p class="mt-1 text-xl font-extrabold text-brand-950 tabular-nums">{{ $c[1] }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-3xl bg-white border border-ice-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-ice-200"><p class="font-extrabold text-brand-950">Posisi Stok & ROP*</p></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="text-left text-[11px] uppercase text-gray-400 border-b border-ice-200">
                    <th class="px-4 py-2">Bahan</th><th class="px-3 py-2 text-right">N</th><th class="px-3 py-2 text-right">ROP*</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Pesan</th>
                </tr></thead>
                <tbody>
                @forelse($posisi as $r)
                    <tr class="border-b border-ice-100">
                        <td class="px-4 py-2 font-bold text-brand-950">{{ $r['material_name'] }}</td>
                        <td class="px-3 py-2 text-right tabular-nums {{ (float)$r['n'] < 0 ? 'text-red-600 font-bold' : '' }}">{{ $r['n'] }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $r['rop_star'] }}</td>
                        <td class="px-3 py-2">{{ $r['status'] }}</td>
                        <td class="px-3 py-2 text-amber-700">{{ $r['action_message'] ?? '—' }}</td>
                    </tr>
                @empty <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada bahan aktif.</td></tr> @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>