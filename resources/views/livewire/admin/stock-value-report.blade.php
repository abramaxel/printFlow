<div class="w-full space-y-4">
    <div class="forest-hero relative overflow-hidden rounded-3xl text-white shadow-lg p-6 sm:p-8">
        <div class="forest-dots absolute inset-0 opacity-40"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Valuasi Stok</h1>
                <p class="mt-1 text-emerald-100/75 text-sm">Nilai persediaan pada harga beli · per {{ $generated_at->format('d M Y H:i') }}</p>
            </div>
            <a href="{{ route('admin.reports.stock-value.pdf') }}" target="_blank" rel="noopener" class="px-5 py-3 rounded-2xl bg-signal-400 text-brand-950 font-extrabold hover:bg-signal-500">Unduh PDF</a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach([
            ['Nilai Stok (fisik)', 'Rp '.number_format($summary['nilai_stok'],0,',','.')],
            ['Nilai Usable', 'Rp '.number_format($summary['nilai_usable'],0,',','.')],
            ['Nilai Terblokir', 'Rp '.number_format($summary['nilai_blok'],0,',','.')],
            ['Batch Bermasalah', $summary['batch_bermasalah'].' batch'],
        ] as $c)
            <div class="rounded-2xl bg-white border border-ice-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ $c[0] }}</p>
                <p class="mt-1 text-lg font-extrabold text-brand-950 tabular-nums">{{ $c[1] }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-3xl bg-white border border-ice-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-ice-200"><p class="font-extrabold text-brand-950">Nilai per Divisi</p></div>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-[11px] uppercase text-gray-400 border-b border-ice-200">
                <th class="px-4 py-2">Divisi</th><th class="px-3 py-2 text-right">Bahan</th><th class="px-3 py-2 text-right">Nilai Stok</th><th class="px-3 py-2 text-right">Usable</th><th class="px-4 py-2 text-right">Terblokir</th></tr></thead>
            <tbody>
            @forelse($per_category as $c)
                <tr class="border-b border-ice-100">
                    <td class="px-4 py-2 font-bold">{{ $c['name'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ $c['bahan'] }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($c['nilai_stok'],0,',','.') }}</td>
                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($c['nilai_usable'],0,',','.') }}</td>
                    <td class="px-4 py-2 text-right tabular-nums {{ $c['nilai_blok']>0?'text-red-600 font-bold':'' }}">{{ number_format($c['nilai_blok'],0,',','.') }}</td>
                </tr>
            @empty <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada bahan.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</div>