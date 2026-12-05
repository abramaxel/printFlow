<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #10201a; }
  h1 { font-size: 16px; margin: 0 0 2px; }
  h2 { font-size: 12px; margin: 14px 0 4px; border-bottom: 2px solid #0a3f33; padding-bottom: 2px; }
  .meta { color: #567; font-size: 9px; margin-bottom: 8px; }
  .cards { width: 100%; margin-bottom: 6px; } .cards td { border: 1px solid #cde; padding: 5px 7px; } .cards b { font-size: 13px; display: block; }
  table.data { width: 100%; border-collapse: collapse; margin-top: 3px; }
  table.data th { background: #0a3f33; color: #fff; padding: 4px 5px; text-align: left; font-size: 9px; }
  table.data td { border-bottom: 1px solid #dde8e4; padding: 3px 5px; }
  .num { text-align: right; } .bad { color: #b91c1c; font-weight: bold; } .muted { color: #89a; }
</style></head>
<body>
  <h1>Laporan Valuasi Stok</h1>
  <div class="meta">Dicetak {{ $generated_at->format('d M Y H:i') }} · nilai pada harga beli · usable = stok bebas blokir</div>

  <table class="cards"><tr>
    <td>Nilai stok <b>Rp {{ number_format($summary['nilai_stok'],0,',','.') }}</b></td>
    <td>Nilai usable <b>Rp {{ number_format($summary['nilai_usable'],0,',','.') }}</b></td>
    <td>Terblokir <b class="bad">Rp {{ number_format($summary['nilai_blok'],0,',','.') }}</b></td>
    <td>Batch bermasalah <b>{{ $summary['batch_bermasalah'] }} (Rp {{ number_format($summary['nilai_batch_bermasalah'],0,',','.') }})</b></td>
  </tr></table>

  <h2>Nilai per Divisi</h2>
  <table class="data">
    <tr><th>Divisi</th><th class="num">Bahan</th><th class="num">Nilai stok</th><th class="num">Usable</th><th class="num">Terblokir</th></tr>
    @forelse($per_category as $c)
      <tr><td>{{ $c['name'] }}</td><td class="num">{{ $c['bahan'] }}</td>
        <td class="num">{{ number_format($c['nilai_stok'],0,',','.') }}</td>
        <td class="num">{{ number_format($c['nilai_usable'],0,',','.') }}</td>
        <td class="num {{ $c['nilai_blok']>0?'bad':'' }}">{{ number_format($c['nilai_blok'],0,',','.') }}</td></tr>
    @empty <tr><td colspan="5" class="muted">Belum ada bahan.</td></tr> @endforelse
  </table>

  <h2>Nilai per Bahan</h2>
  <table class="data">
    <tr><th>Bahan</th><th>Divisi</th><th class="num">S</th><th class="num">U</th><th class="num">R</th><th class="num">N</th><th>Status</th><th class="num">Harga beli</th><th class="num">Nilai usable</th></tr>
    @forelse($rows as $r)
      <tr><td>{{ $r['name'] }}</td><td>{{ $r['category'] }}</td>
        <td class="num">{{ $r['s'] }}</td><td class="num">{{ $r['u'] }}</td><td class="num">{{ $r['r'] }}</td><td class="num">{{ $r['n'] }}</td>
        <td>{{ $r['status'] }}</td><td class="num">{{ number_format($r['pp'],0,',','.') }}</td>
        <td class="num"><b>{{ number_format($r['nilai_usable'],0,',','.') }}</b></td></tr>
    @empty <tr><td colspan="9" class="muted">Belum ada bahan.</td></tr> @endforelse
  </table>

  <h2>Batch Bermasalah (uang terkunci)</h2>
  <table class="data">
    <tr><th>Batch</th><th>Bahan</th><th class="num">Sisa</th><th class="num">Harga</th><th class="num">Nilai</th><th>Kedaluwarsa</th><th>Status</th></tr>
    @forelse($bad_batches as $b)
      <tr><td>{{ $b['batch'] }}</td><td>{{ $b['material'] }}</td>
        <td class="num">{{ $b['remaining'] }}</td><td class="num">{{ number_format($b['unit_cost'],0,',','.') }}</td>
        <td class="num bad">{{ number_format($b['nilai'],0,',','.') }}</td><td>{{ $b['expiry'] ?? '-' }}</td><td>{{ $b['status'] }}</td></tr>
    @empty <tr><td colspan="7" class="muted">Tidak ada batch bermasalah.</td></tr> @endforelse
  </table>
</body></html>