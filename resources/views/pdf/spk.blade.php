<!doctype html>
<html><head><meta charset="utf-8"><style>
@page { margin: 9mm 9mm 11mm 9mm; }
* { box-sizing: border-box; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 7.4pt; color: #111827; margin: 0; }
table { width: 100%; border-collapse: collapse; }
td, th { vertical-align: top; }
.band { background: #0b3d2e; color: #ffffff; padding: 7px 9px; }
.band .co { font-size: 13pt; font-weight: bold; letter-spacing: .5px; }
.band .sub { font-size: 6.4pt; color: #cfe6dd; letter-spacing: 1.6px; text-transform: uppercase; }
.band .no { font-size: 11.5pt; font-weight: bold; color: #c8ec3f; }
.band .inv { font-size: 6.6pt; color: #cfe6dd; }
.rule { height: 2.5px; background: #c8ec3f; }
.meta { border: 1px solid #d7e3e0; background: #f6faf8; padding: 6px 8px; }
.lab { font-size: 5.9pt; color: #6b7280; text-transform: uppercase; letter-spacing: .7px; }
.val { font-size: 7.6pt; font-weight: bold; color: #0b3d2e; }
.sec { margin-top: 7px; }
.sec-t { font-size: 6.3pt; font-weight: bold; letter-spacing: 1.3px; text-transform: uppercase; color: #0b3d2e; border-bottom: 1.2px solid #0b3d2e; padding-bottom: 2px; margin-bottom: 3px; }
.grid th { background: #0b3d2e; color: #fff; font-size: 6.2pt; text-transform: uppercase; letter-spacing: .6px; padding: 3.5px 4px; text-align: left; }
.grid td { padding: 3.5px 4px; border-bottom: 1px solid #e6efec; font-size: 7pt; }
.grid tr:nth-child(even) td { background: #f6faf8; }
.r { text-align: right; }
.c { text-align: center; }
.mono { font-family: "DejaVu Sans Mono", monospace; font-size: 6.3pt; }
.mut { color: #6b7280; }
.ok { color: #15803d; font-weight: bold; }
.warn { color: #b45309; font-weight: bold; }
.bad { color: #b91c1c; font-weight: bold; }
.pill { display: inline-block; padding: 1px 5px; border-radius: 7px; font-size: 6pt; font-weight: bold; background: #e8f3ee; color: #0b3d2e; }
.note { border: 1px solid #d7e3e0; background: #fffdf2; padding: 5px 7px; font-size: 6.8pt; }
.sign td { padding-top: 22px; text-align: center; font-size: 6.3pt; color: #374151; }
.sign .line { border-top: 1px solid #9ca3af; padding-top: 2px; margin: 0 8px; }
.foot { margin-top: 8px; border-top: 1px solid #d7e3e0; padding-top: 3px; font-size: 5.9pt; color: #6b7280; }
.flab { font-size:5.6pt; color:#6b7280; text-transform:uppercase; letter-spacing:.7px; }
.foot-note { margin-top:3px; font-size:5.8pt; color:#6b7280; line-height:1.4; }
.nobreak { page-break-inside: avoid; }
</style></head><body>

<div class="band">
  <table><tr>
    <td style="width:56%">
      <div class="co">MURNI JAYA</div>
      <div class="sub">Surat Perintah Kerja</div>
    </td>
    <td style="width:44%; text-align:right">
      <div class="no">{{ $order->spk_number }}</div>
      <div class="inv">Invoice {{ $order->invoice_number }}</div>
    </td>
  </tr></table>
</div>
<div class="rule"></div>

<table class="sec"><tr>
  <td style="width:96px; padding-right:8px" class="nobreak">
    <img src="data:image/png;base64,{{ $codeImg }}" style="width:92px; height:{{ $codeKind === 'qr' ? '92' : '46' }}px">
    <div class="mono c" style="margin-top:2px">{{ $order->spk_number }}</div>
    <div class="c mut" style="font-size:5.6pt">{{ $codeKind === 'qr' ? 'Pindai untuk detail & verifikasi' : 'Kode batang SPK' }}</div>
  </td>
  <td>
    <div class="meta nobreak">
      <table>
        <tr>
          <td style="width:50%; padding-bottom:4px"><div class="lab">Diterbitkan (ambil bahan)</div><div class="val">{{ $issuedAt }}</div></td>
          <td style="width:50%; padding-bottom:4px"><div class="lab">Dikerjakan oleh</div><div class="val">{{ $workerName }}</div><div class="mut" style="font-size:6pt">{{ $workerRole }}</div></td>
        </tr>
        <tr>
          <td style="padding-bottom:4px"><div class="lab">Pelanggan</div><div class="val">{{ $customer }}</div><div class="mut" style="font-size:6pt">{{ $customerPhone }}</div></td>
          <td style="padding-bottom:4px">
            <div class="lab">Deadline produksi</div>
            @if($deadline)
              <div class="val {{ $daysLeft !== null && $daysLeft < 0 ? 'bad' : ($daysLeft !== null && $daysLeft <= 2 ? 'warn' : '') }}">{{ $deadline }}</div>
              <div class="mut" style="font-size:6pt">
                {{ $daysLeft < 0 ? 'lewat '.abs($daysLeft).' hari' : ($daysLeft === 0 ? 'jatuh tempo hari ini' : $daysLeft.' hari lagi') }}
              </div>
            @else
              <div class="val mut">Tanpa deadline</div>
              <div class="mut" style="font-size:6pt">gunakan urutan antrean</div>
            @endif
          </td>
        </tr>
        <tr>
          <td><div class="lab">Serah terima</div><div class="val">{{ $shipLabel }}</div></td>
          <td><div class="lab">Prioritas / total qty</div><div class="val">{{ $priority }} · {{ $totalQty }} unit</div></td>
        </tr>
      </table>
    </div>
    <div class="mut" style="font-size:6pt; margin-top:3px">Batch produksi: <span class="mono">{{ $batchCodes }}</span></div>
  </td>
</tr></table>

<div class="sec nobreak">
  <div class="sec-t">Pekerjaan</div>
  <table class="grid">
    <tr><th style="width:16px">No</th><th>Layanan &amp; spesifikasi</th><th class="r" style="width:34px">Qty</th><th class="r" style="width:52px">Luas total</th><th style="width:62px">SLA</th></tr>
    @foreach($items as $i => $it)
      <tr>
        <td class="c">{{ $i + 1 }}</td>
        <td>
          <b>{{ $it['service'] }}</b><br>
          <span class="mut">{{ $it['size'] }} · {{ $it['dim'] }} · {{ $it['area'] }}/unit · bahan {{ $it['material'] }}</span><br>
          <span class="pill">{{ $it['design'] }}</span>
          @if($it['notes'])<br><span class="mut">Catatan: {{ $it['notes'] }}</span>@endif
        </td>
        <td class="r"><b>{{ $it['qty'] }}</b></td>
        <td class="r">{{ $it['total_area'] }}</td>
        <td>{{ $it['sla'] }}@if($it['sla_days'])<br><span class="mut">{{ $it['sla_days'] }} hari</span>@endif</td>
      </tr>
    @endforeach
  </table>
</div>

<div class="sec nobreak">
  <div class="sec-t">Bahan yang dipakai (FIFO)</div>
  @if(count($materialRows))
    <table class="grid">
      <tr><th>Bahan</th><th class="r" style="width:56px">Kebutuhan</th><th class="r" style="width:52px">Diambil</th><th class="r" style="width:44px">Sisa</th><th style="width:110px">Batch sumber</th></tr>
      @foreach($materialRows as $m)
        <tr>
          <td><b>{{ $m['name'] }}</b> <span class="mut">({{ $m['unit'] }})</span></td>
          <td class="r">{{ $m['need'] }}</td>
          <td class="r {{ $m['done'] ? 'ok' : 'warn' }}">{{ $m['taken'] }}</td>
          <td class="r {{ $m['done'] ? 'mut' : 'bad' }}">{{ $m['rest'] }}</td>
          <td class="mono">{{ $m['src'] }}</td>
        </tr>
      @endforeach
    </table>
    <div class="mut" style="font-size:6pt; margin-top:2px">Diambil = jumlah yang sudah dipotong dari gudang saat konfirmasi ambil bahan. Sisa &gt; 0 wajib diambil sebelum cetak selesai.</div>
  @else
    <div class="note">Belum ada requirement bahan tercatat untuk pesanan ini.</div>
  @endif
</div>

@if($orderNotes || $address)
  <div class="sec nobreak">
    <div class="sec-t">Catatan &amp; pengiriman</div>
    <div class="note">
      @if($orderNotes)<b>Catatan pesanan:</b> {{ $orderNotes }}<br>@endif
      @if($address)<b>Alamat kirim:</b> {{ $address }}@endif
    </div>
  </div>
@endif

<table class="sign nobreak">
  <tr>
    <td style="width:33%"><div class="line">Dikerjakan · {{ $workerName }}</div></td>
    <td style="width:33%"><div class="line">Quality Control</div></td>
    <td style="width:34%"><div class="line">Gudang / Verifikasi bahan</div></td>
  </tr>
</table>

<div class="foot">
  <table>
    <tr>
      <td style="width:34%"><span class="flab">Nomor SPK</span><br><b>{{ $order->spk_number }}</b></td>
      <td style="width:20%"><span class="flab">Cetakan ke</span><br><b>{{ $printCount ?? 1 }}</b></td>
      <td style="width:46%"><span class="flab">Diterbitkan (ambil bahan)</span><br>{{ $issuedAt }} · {{ $workerName }}</td>
    </tr>
    <tr>
      <td colspan="2"><span class="flab">Dicetak pada</span><br>{{ $printedAt }}</td>
      <td class="r"><span class="flab">Status dokumen</span><br>Asli · simpan bersama hasil cetak</td>
    </tr>
  </table>
  <div class="foot-note">Pindai QR untuk kartu kerja: absen mulai/selesai, serah terima shift, lapor kendala. Aksi bahan / QC / kirim tetap satu pintu di Antrian Produksi.</div>
</div>

</body></html>
