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
  <h1>Laporan Margin & Diskon</h1>
  <div class="meta">Dicetak {{ $generated_at->format('d M Y H:i') }} · periode {{ $from }} s/d {{ $to }} · margin atas biaya bahan, bukan laba bersih</div>

  <table class="cards"><tr>
    <td>Nilai jual <b>Rp {{ number_format($margin['total_jual'],0,',','.') }}</b></td>
    <td>Biaya bahan <b>Rp {{ number_format($margin['total_biaya'],0,',','.') }}</b></td>
    <td>Margin bahan <b>Rp {{ number_format($margin['total_margin'],0,',','.') }}</b></td>
    <td>Diskon <b class="bad">Rp {{ number_format($discount['total'],0,',','.') }} ({{ $discount['pct'] }}%)</b></td>
  </tr></table>

  <h2>A3 · Margin per Pesanan</h2>
  <table class="data">
    <tr><th>Invoice</th><th>Pelanggan</th><th class="num">Jual</th><th class="num">Biaya bahan</th><th class="num">Margin</th><th class="num">%</th><th>Catatan</th></tr>
    @forelse($margin['rows'] as $r)
      <tr><td>{{ $r['invoice'] }}</td><td>{{ $r['customer'] }}</td>
        <td class="num">{{ number_format($r['jual'],0,',','.') }}</td>
        <td class="num">{{ number_format($r['biaya'],0,',','.') }}</td>
        <td class="num {{ $r['margin']<0?'bad':'' }}">{{ number_format($r['margin'],0,',','.') }}</td>
        <td class="num">{{ $r['pct'] }}%</td>
        <td class="muted">{{ $r['has_cost'] ? '' : 'belum produksi' }}</td></tr>
    @empty <tr><td colspan="7" class="muted">Tidak ada pesanan.</td></tr> @endforelse
  </table>

  <h2>A4 · Diskon per Pelanggan</h2>
  <table class="data">
    <tr><th>Pelanggan</th><th class="num">Item didiskon</th><th class="num">Nilai jual</th><th class="num">Diskon</th></tr>
    @forelse($discount['per_customer'] as $c)
      <tr><td>{{ $c['name'] }}</td><td class="num">{{ $c['count'] }}</td><td class="num">{{ number_format($c['jual'],0,',','.') }}</td><td class="num bad">{{ number_format($c['diskon'],0,',','.') }}</td></tr>
    @empty <tr><td colspan="4" class="muted">Tidak ada diskon.</td></tr> @endforelse
  </table>

  <h2>A4 · Diskon per Layanan</h2>
  <table class="data">
    <tr><th>Layanan</th><th class="num">Item didiskon</th><th class="num">Nilai jual</th><th class="num">Diskon</th></tr>
    @forelse($discount['per_service'] as $c)
      <tr><td>{{ $c['name'] }}</td><td class="num">{{ $c['count'] }}</td><td class="num">{{ number_format($c['jual'],0,',','.') }}</td><td class="num bad">{{ number_format($c['diskon'],0,',','.') }}</td></tr>
    @empty <tr><td colspan="4" class="muted">Tidak ada diskon.</td></tr> @endforelse
  </table>

  @if($discount['has_cs'])
  <h2>A4 · Diskon per CS</h2>
  <table class="data">
    <tr><th>CS</th><th class="num">Item didiskon</th><th class="num">Nilai jual</th><th class="num">Diskon</th></tr>
    @forelse($discount['per_cs'] as $c)
      <tr><td>{{ $c['name'] }}</td><td class="num">{{ $c['count'] }}</td><td class="num">{{ number_format($c['jual'],0,',','.') }}</td><td class="num bad">{{ number_format($c['diskon'],0,',','.') }}</td></tr>
    @empty <tr><td colspan="4" class="muted">Tidak ada diskon.</td></tr> @endforelse
  </table>
  @endif
</body></html>