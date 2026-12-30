<!doctype html><html><head><meta charset="utf-8"><style>
@page{margin:14mm 12mm}
body{font-family:DejaVu Sans,sans-serif;font-size:9pt;color:#111827;margin:0}
table{width:100%;border-collapse:collapse} td,th{vertical-align:top}
.wm{position:fixed;top:24%;left:0;width:100%;text-align:center;z-index:-1}
.wm img{width:88%}
.page{position:relative;z-index:2}
.shop b{font-size:15pt;color:#0b3d2e}
.shop div{font-size:7.5pt;color:#4b5563;line-height:1.45}
.invbox{border:1px solid #d1d5db;padding:7px 9px;font-size:8pt;background:#fbfdfc}
.invbox .t{font-size:11pt;font-weight:bold;letter-spacing:2px;margin-bottom:4px}
.invbox td{padding:1.5px 0}
.lab{color:#6b7280}
.badge{display:inline-block;padding:2px 8px;font-size:7.5pt;font-weight:bold;color:#fff;border-radius:2px}
.b-lunas{background:#22c55e}.b-sebagian{background:#f59e0b}.b-belum{background:#ef4444}.b-batal{background:#6b7280}
.sec{font-size:8pt;font-weight:bold;letter-spacing:1px;text-transform:uppercase;margin:10px 0 4px}
.grid th{background:#0f172a;color:#fff;font-size:7.5pt;text-align:left;padding:5px 6px}
.grid td{border:1px solid #e5e7eb;padding:5px 6px;font-size:8pt}
.r{text-align:right}.c{text-align:center}
.tot{width:46%;margin-left:54%;font-size:8.5pt}
.tot td{padding:2.5px 6px}
.tot .gt{border-top:2px solid #0f172a;font-weight:bold;font-size:10pt}
.green{color:#16a34a;font-weight:bold}
.pay th{background:#0f172a;color:#fff;font-size:7.5pt;text-align:left;padding:4px 6px}
.pay td{border:1px solid #e5e7eb;padding:4px 6px;font-size:8pt}
.foot{margin-top:12px;border-top:1px solid #e5e7eb;padding-top:6px;font-size:7pt;color:#6b7280;line-height:1.5}
</style></head><body>

@if($wm)<div class="wm"><img src="data:image/png;base64,{{ $wm }}" alt=""></div>@endif

<div class="page">
<table class="head" style="margin-bottom:10px"><tr>
  <td class="shop" style="width:55%">
    <b>{{ $shop['name'] }}</b>
    <div>{{ $shop['address'] }}<br>{{ $shop['phone'] }}<br>{{ $shop['hours'] }}</div>
  </td>
  <td style="width:45%">
    <div class="invbox">
      <div class="t">INVOICE</div>
      <table>
        <tr><td class="lab">No. Invoice</td><td class="r"><b>{{ $number }}</b></td></tr>
        <tr><td class="lab">Tanggal Terbit</td><td class="r">{{ optional($invoice->created_at)->format('d M Y') }}</td></tr>
        <tr><td class="lab">Jatuh Tempo</td><td class="r">{{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d M Y') : '-' }}</td></tr>
        <tr><td class="lab">Status</td><td class="r"><span class="badge {{ $state==='LUNAS'?'b-lunas':($state==='SEBAGIAN'?'b-sebagian':($state==='BATAL'?'b-batal':'b-belum')) }}">{{ $state }}</span></td></tr>
      </table>
    </div>
  </td>
</tr></table>

<table><tr>
  <td style="width:55%">
    <div class="sec">Ditagihkan Kepada</div>
    <b>{{ $order->user->name ?? '-' }}</b><br>
    <span style="font-size:8pt;color:#4b5563">{{ $order->user->email ?? '-' }}<br>{{ $order->user->phone ?? '-' }}</span>
  </td>
  <td style="width:45%;text-align:right;font-size:8pt">
    Metode: <b>{{ $metode }}</b><br>Skema: <b>{{ $skema }}</b>
  </td>
</tr></table>

<div class="sec">Rincian Pesanan</div>
<table class="grid">
  <tr><th class="c" style="width:4%">#</th><th style="width:30%">Layanan / Spesifikasi</th><th style="width:16%">Bahan</th><th class="c" style="width:14%">Luas / Qty</th><th class="r" style="width:12%">Harga Satuan</th><th class="r" style="width:10%">Diskon</th><th class="r" style="width:14%">Subtotal</th></tr>
  @foreach($lines as $i => $l)
  <tr>
    <td class="c">{{ $i + 1 }}</td>
    <td><b>{{ $l['service'] }}</b><br><span style="font-size:7pt;color:#6b7280">{{ $l['dur'] }}</span></td>
    <td>{{ $l['material'] }}</td>
    <td class="c">{{ $l['luasqty'] }}</td>
    <td class="r">Rp {{ number_format($l['unit'],0,',','.') }}</td>
    <td class="r">Rp {{ number_format($l['disc'],0,',','.') }}</td>
    <td class="r"><b>Rp {{ number_format($l['sub'],0,',','.') }}</b></td>
  </tr>
  @endforeach
</table>

<table class="tot">
  <tr><td class="lab">Subtotal</td><td class="r">Rp {{ number_format($subtotal,0,',','.') }}</td></tr>
  <tr><td class="lab">Ongkos Kirim</td><td class="r">Rp {{ number_format($ongkir,0,',','.') }}</td></tr>
  <tr><td class="lab">Diskon</td><td class="r">- Rp {{ number_format($diskon,0,',','.') }}</td></tr>
  <tr class="gt"><td>TOTAL TAGIHAN</td><td class="r">Rp {{ number_format($total,0,',','.') }}</td></tr>
  <tr><td class="lab">Sudah Dibayar</td><td class="r green">Rp {{ number_format($paid,0,',','.') }}</td></tr>
  <tr><td class="lab">Sisa Tagihan</td><td class="r {{ $sisa > 0 ? '' : 'green' }}">Rp {{ number_format($sisa,0,',','.') }}</td></tr>
</table>

@if(count($pays))
<div class="sec">Riwayat Pembayaran Terverifikasi</div>
<table class="pay">
  <tr><th style="width:30%">Tanggal</th><th style="width:25%">Metode</th><th class="r" style="width:25%">Nominal</th><th class="c" style="width:20%">Status</th></tr>
  @foreach($pays as $p)
  <tr><td>{{ $p['date'] }}</td><td>{{ $p['method'] }}</td><td class="r">Rp {{ number_format($p['amount'],0,',','.') }}</td><td class="c"><span class="badge b-lunas">VERIFIED</span></td></tr>
  @endforeach
</table>
@endif

<div class="foot">
  <b>{{ $shop['footer'] }}</b><br>
  Dokumen ini diterbitkan secara elektronik dan sah tanpa tanda tangan basah. Harga sudah termasuk pajak (PPN). Simpan invoice ini sebagai bukti transaksi.<br>
  Dicetak: {{ now()->format('d M Y, H:i') }} &bull; {{ $number }}
</div>
</div>
</body></html>
