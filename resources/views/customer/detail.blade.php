<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0b3d2e"><title>Rincian {{ $invoice->invoice_number }}</title>
<style>
body{margin:0;background:#eef4f2;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:#0f172a}
.wrap{max-width:560px;margin:0 auto;padding:0 0 96px}
.hero{background:linear-gradient(135deg,#0b3d2e,#124f3c);color:#fff;padding:16px 18px;border-radius:0 0 22px 22px}
.back{color:#c8ec3f;text-decoration:none;font-size:13px;font-weight:700}
.no{font-size:20px;font-weight:800;margin:6px 0 2px}
.sub{font-size:12px;color:#b9d6cb}
.pill{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:800;margin-top:8px}
.p-lunas{background:#c8ec3f;color:#0b3d2e}.p-seb{background:#f59e0b;color:#3b2506}.p-bel{background:#fee2e2;color:#991b1b}
.body{padding:14px}
.card{background:#fff;border:1px solid #d7e3e0;border-radius:18px;padding:14px;margin-bottom:12px}
.t{font-size:10px;letter-spacing:.16em;text-transform:uppercase;color:#64748b;font-weight:800;margin-bottom:8px}
.item{border:1px solid #e6efec;border-radius:14px;padding:11px;margin-bottom:9px}
.row{display:flex;justify-content:space-between;gap:10px;font-size:13px;padding:3px 0}
.lab{color:#64748b}.val{font-weight:700;color:#0b3d2e}
.r{text-align:right}
.tot{border-top:2px solid #0b3d2e;margin-top:6px;padding-top:6px;font-weight:800}
.green{color:#16a34a}.bad{color:#b91c1c}
.bar{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #d7e3e0;padding:10px 14px calc(10px + env(safe-area-inset-bottom));max-width:560px;margin:0 auto;display:flex;gap:10px}
.btn{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;border-radius:14px;padding:13px;font-size:14px;font-weight:800;text-decoration:none}
.view{background:#0b3d2e;color:#c8ec3f}.dl{background:#c8ec3f;color:#0b3d2e}
.scroll{max-height:220px;overflow-y:auto;scrollbar-width:thin;scrollbar-color:#1d6247 #e2edf0}
.scroll::-webkit-scrollbar{width:8px}.scroll::-webkit-scrollbar-track{background:#e2edf0;border-radius:8px}.scroll::-webkit-scrollbar-thumb{background:#1d6247;border-radius:8px}
</style></head><body><div class="wrap">
<div class="hero">
  <a class="back" href="{{ $backUrl }}">← Beranda</a>
  <div class="no">{{ $invoice->invoice_number }}</div>
  <div class="sub">{{ $order->user->name }} · {{ optional($invoice->created_at)->format('d M Y') }}</div>
  <span class="pill {{ $state==='LUNAS'?'p-lunas':($state==='SEBAGIAN'?'p-seb':'p-bel') }}">{{ $state }}</span>
</div>
<div class="body">
  <div class="card">
    <div class="t">Rincian pesanan</div>
    @foreach($lines as $i=>$l)
      <div class="item">
        <div class="row"><div><b>{{ $l['service'] }}</b><div class="lab">{{ $l['size'] }} · {{ $l['dim'] }} · {{ $l['area'] }}/unit</div><div class="lab">Bahan {{ $l['material'] }} · {{ $l['sla'] }}</div>@if($l['notes'])<div class="lab">Catatan: {{ $l['notes'] }}</div>@endif</div>
        <div class="r"><div class="val">{{ $l['qty'] }} unit</div><div class="lab">@ Rp {{ number_format($l['unit'],0,',','.') }}</div></div></div>
        <div class="row"><span class="lab">Diskon</span><span>- Rp {{ number_format($l['disc'],0,',','.') }}</span></div>
        <div class="row"><span class="lab">Subtotal</span><span class="val">Rp {{ number_format($l['sub'],0,',','.') }}</span></div>
      </div>
    @endforeach
    <div class="row"><span class="lab">Subtotal</span><span>Rp {{ number_format($subtotal,0,',','.') }}</span></div>
    <div class="row"><span class="lab">Ongkos kirim</span><span>Rp {{ number_format($ongkir,0,',','.') }}</span></div>
    <div class="row"><span class="lab">Diskon</span><span>- Rp {{ number_format($diskon,0,',','.') }}</span></div>
    <div class="row tot"><span>Total tagihan</span><span>Rp {{ number_format($total,0,',','.') }}</span></div>
    <div class="row"><span class="lab">Sudah dibayar</span><span class="green">Rp {{ number_format($paid,0,',','.') }}</span></div>
    <div class="row"><span class="lab">Sisa</span><span class="{{ $sisa>0?'bad':'green' }}">Rp {{ number_format($sisa,0,',','.') }}</span></div>
  </div>
  @if(count($pays))
  <div class="card"><div class="t">Riwayat pembayaran</div><div class="scroll">
    @foreach($pays as $p)<div class="row"><div><b>{{ $p['method'] }}</b><div class="lab">{{ $p['date'] }}</div></div><div class="r"><span class="val">Rp {{ number_format($p['amount'],0,',','.') }}</span><div class="lab">{{ $p['status'] }}</div></div></div>@endforeach
  </div></div>
  @endif
</div>
  <x-cara-bayar :sisa="$sisa" :method="$invoice->payment_method ?? 'transfer'" :scheme="$scheme ?? 'full'" :bank="$bank ?? null" :wa="$wa ?? null" :dp="$dp ?? null" />
<div class="bar">
  <a class="btn view" href="{{ $pdfUrl }}" target="_blank" rel="noopener">
    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
    Lihat</a>
  <a class="btn dl" href="{{ $dlUrl }}">
    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
    Unduh</a>
</div>
</div></body></html>
