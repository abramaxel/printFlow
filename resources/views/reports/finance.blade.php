<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #10201a; }
  h1 { font-size: 16px; margin: 0 0 2px; }
  h2 { font-size: 12px; margin: 14px 0 4px; border-bottom: 2px solid #0a3f33; padding-bottom: 2px; }
  .meta { color: #567; font-size: 9px; margin-bottom: 8px; }
  .cards { width: 100%; margin-bottom: 6px; }
  .cards td { border: 1px solid #cde; padding: 5px 7px; }
  .cards b { font-size: 13px; display: block; }
  table.data { width: 100%; border-collapse: collapse; margin-top: 3px; }
  table.data th { background: #0a3f33; color: #fff; padding: 4px 5px; text-align: left; font-size: 9px; }
  table.data td { border-bottom: 1px solid #dde8e4; padding: 3px 5px; }
  .num { text-align: right; } .bad { color: #b91c1c; font-weight: bold; } .muted { color: #89a; }
</style></head>
<body>
  <h1>Laporan Keuangan — Kas Masuk & Piutang</h1>
  <div class="meta">Dicetak {{ $generated_at->format('d M Y H:i') }} · kas periode {{ $from }} s/d {{ $to }} · piutang per hari ini</div>

  <table class="cards"><tr>
    <td>Kas masuk <b>Rp {{ number_format($cash['total'],0,',','.') }}</b></td>
    <td>Jumlah pembayaran <b>{{ $cash['count'] }}</b></td>
    <td>Total piutang <b class="bad">Rp {{ number_format($receivables['total'],0,',','.') }}</b></td>
    <td>Invoice bersisa <b>{{ $receivables['count'] }}</b></td>
  </tr></table>

  <h2>A1 · Kas Masuk per Metode</h2>
  <table class="data">
    <tr><th>Metode</th><th class="num">Transaksi</th><th class="num">Nilai</th></tr>
    @forelse($cash['by_method'] as $m => $v)
      <tr><td>{{ $m }}</td><td class="num">{{ $v['count'] }}</td><td class="num">Rp {{ number_format($v['total'],0,',','.') }}</td></tr>
    @empty <tr><td colspan="3" class="muted">Belum ada pembayaran terverifikasi pada periode ini.</td></tr> @endforelse
  </table>

  <h2>A2 · Umur Piutang</h2>
  <table class="data">
    <tr><th>Kategori</th><th class="num">Invoice</th><th class="num">Nilai</th></tr>
    @foreach($receivables['aging'] as $a)
      <tr><td>{{ $a['label'] }}</td><td class="num">{{ $a['count'] }}</td><td class="num {{ $a['key']!='current' && $a['total']>0 ? 'bad':'' }}">Rp {{ number_format($a['total'],0,',','.') }}</td></tr>
    @endforeach
  </table>

  <h2>A2 · Piutang per Pelanggan</h2>
  <table class="data">
    <tr><th>Pelanggan</th><th class="num">Belum JT</th><th class="num">1–30</th><th class="num">31–60</th><th class="num">61–90</th><th class="num">&gt;90</th><th class="num">Total</th></tr>
    @forelse($receivables['per_customer'] as $c)
      <tr>
        <td>{{ $c['customer'] }}</td>
        <td class="num">{{ number_format($c['current'],0,',','.') }}</td>
        <td class="num">{{ number_format($c['b1_30'],0,',','.') }}</td>
        <td class="num">{{ number_format($c['b31_60'],0,',','.') }}</td>
        <td class="num">{{ number_format($c['b61_90'],0,',','.') }}</td>
        <td class="num bad">{{ number_format($c['b90'],0,',','.') }}</td>
        <td class="num"><b>{{ number_format($c['total'],0,',','.') }}</b></td>
      </tr>
    @empty <tr><td colspan="7" class="muted">Tidak ada piutang.</td></tr> @endforelse
  </table>

  <h2>A2 · Rincian Invoice Bersisa</h2>
  <table class="data">
    <tr><th>Invoice</th><th>Pelanggan</th><th class="num">Total</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Jatuh tempo</th><th class="num">Telat (hari)</th></tr>
    @forelse($receivables['lines'] as $l)
      <tr><td>#{{ $l['invoice_id'] }}</td><td>{{ $l['customer'] }}</td>
        <td class="num">{{ number_format($l['total'],0,',','.') }}</td>
        <td class="num">{{ number_format($l['paid'],0,',','.') }}</td>
        <td class="num bad">{{ number_format($l['sisa'],0,',','.') }}</td>
        <td>{{ $l['due_date'] ?? '-' }}</td><td class="num">{{ $l['overdue'] }}</td></tr>
    @empty <tr><td colspan="7" class="muted">Tidak ada.</td></tr> @endforelse
  </table>
</body></html>