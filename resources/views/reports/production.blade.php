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
  .num { text-align: right; } .bad { color: #b91c1c; font-weight: bold; } .ok { color: #15803d; font-weight: bold; } .muted { color: #89a; }
</style></head>
<body>
  <h1>Laporan Produksi — Output & Ketepatan Deadline</h1>
  <div class="meta">Dicetak {{ $generated_at->format('d M Y H:i') }} · periode {{ $from }} s/d {{ $to }} · selesai = tanggal finished_at</div>

  <table class="cards"><tr>
    <td>Batch selesai <b>{{ $output['batch'] }}</b></td>
    <td>Total m² <b>{{ number_format($output['m2'],2,',','.') }}</b></td>
    <td>Tepat waktu <b class="ok">{{ $deadline['pct_on_time'] }}%</b></td>
    <td>Telat <b class="bad">{{ $deadline['late'] }} (rata {{ $deadline['avg_late'] }} hari)</b></td>
  </tr></table>

  <h2>C1 · Output per Layanan</h2>
  <table class="data">
    <tr><th>Layanan</th><th class="num">Batch</th><th class="num">Qty</th><th class="num">m²</th></tr>
    @forelse($output['per_service'] as $c)
      <tr><td>{{ $c['name'] }}</td><td class="num">{{ $c['batch'] }}</td><td class="num">{{ $c['qty'] }}</td><td class="num">{{ number_format($c['m2'],2,',','.') }}</td></tr>
    @empty <tr><td colspan="4" class="muted">Belum ada output.</td></tr> @endforelse
  </table>

  <h2>C1 · Rincian Batch Selesai</h2>
  <table class="data">
    <tr><th>Batch</th><th>Layanan</th><th class="num">Qty</th><th class="num">m²</th><th>Butuh tgl</th><th>Selesai</th><th>Status</th></tr>
    @forelse($output['rows'] as $r)
      <tr><td>{{ $r['batch'] }}</td><td>{{ $r['service'] }}</td><td class="num">{{ $r['qty'] }}</td><td class="num">{{ number_format($r['m2'],2,',','.') }}</td>
        <td>{{ $r['due'] ?? '-' }}</td><td>{{ $r['finished'] }}</td>
        <td class="{{ $r['on_time']?'ok':'bad' }}">{{ $r['on_time']?'tepat':'telat '.$r['late_days'].'h' }}</td></tr>
    @empty <tr><td colspan="7" class="muted">Belum ada.</td></tr> @endforelse
  </table>

  <h2>C2 · Batch Telat (terlama dulu)</h2>
  <table class="data">
    <tr><th>Batch</th><th>Layanan</th><th>Butuh tgl</th><th>Selesai</th><th class="num">Telat (hari)</th></tr>
    @forelse($deadline['late_rows'] as $r)
      <tr><td>{{ $r['batch'] }}</td><td>{{ $r['service'] }}</td><td>{{ $r['due'] }}</td><td>{{ $r['finished'] }}</td><td class="num bad">{{ $r['late_days'] }}</td></tr>
    @empty <tr><td colspan="5" class="muted">Tidak ada batch telat.</td></tr> @endforelse
  </table>
</body></html>