<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0b3d2e"><title>Invoice {{ $invoice->invoice_number }}</title>
<style>
body{margin:0;background:#eef4f2;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:#0f172a}
.wrap{max-width:560px;margin:0 auto;padding:0 0 40px}
.hero{background:linear-gradient(135deg,#0b3d2e,#124f3c);color:#fff;padding:18px;border-radius:0 0 22px 22px}
.no{font-size:20px;font-weight:800}.sub{font-size:12px;color:#b9d6cb}
.pill{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:800;margin-top:8px}
.p-lunas{background:#c8ec3f;color:#0b3d2e}.p-seb{background:#f59e0b;color:#3b2506}.p-bel{background:#fee2e2;color:#991b1b}
.body{padding:14px}.card{background:#fff;border:1px solid #d7e3e0;border-radius:18px;padding:14px;margin-bottom:12px}
.t{font-size:10px;letter-spacing:.16em;text-transform:uppercase;color:#64748b;font-weight:800;margin-bottom:8px}
.item{border:1px solid #e6efec;border-radius:14px;padding:11px;margin-bottom:9px}
.row{display:flex;justify-content:space-between;gap:10px;font-size:13px;padding:3px 0}.lab{color:#64748b}.val{font-weight:700;color:#0b3d2e}.r{text-align:right}
.tot{border-top:2px solid #0b3d2e;margin-top:6px;padding-top:6px;font-weight:800}.green{color:#16a34a}.bad{color:#b91c1c}
.in{width:100%;border:1px solid #d7e3e0;border-radius:12px;padding:12px;font-size:15px;box-sizing:border-box}
.btn{width:100%;border:0;border-radius:14px;padding:14px;font-size:15px;font-weight:800;background:#0b3d2e;color:#c8ec3f;cursor:pointer}
.ok{background:#dcfce7;border:1px solid #86efac;color:#14532d;border-radius:12px;padding:10px;font-size:13px;font-weight:700;margin-bottom:10px}
.err{background:#fee2e2;border:1px solid #fca5a5;color:#7f1d1d;border-radius:12px;padding:10px;font-size:13px;font-weight:700;margin-bottom:10px}
.scroll{max-height:200px;overflow-y:auto;scrollbar-width:thin;scrollbar-color:#1d6247 #e2edf0}
.scroll::-webkit-scrollbar{width:8px}.scroll::-webkit-scrollbar-track{background:#e2edf0;border-radius:8px}.scroll::-webkit-scrollbar-thumb{background:#1d6247;border-radius:8px}
</style></head><body><div class="wrap">
<div class="hero"><div class="no">{{ $invoice->invoice_number }}</div>
<div class="sub">{{ $order->user->name }} · {{ optional($invoice->created_at)->format('d M Y') }}</div>
<span class="pill {{ $state==='LUNAS'?'p-lunas':($state==='SEBAGIAN'?'p-seb':'p-bel') }}">{{ $state }}</span></div>
<div class="body">
  <div class="card"><div class="t">Rincian pesanan</div>
    @foreach($lines as $l)<div class="item">
      <div class="row"><div><b>{{ $l['service'] }}</b><div class="lab">{{ $l['size'] }} · {{ $l['dim'] }} · {{ $l['area'] }}/unit · {{ $l['material'] }}</div><div class="lab">{{ $l['sla'] }}</div></div>
      <div class="r"><div class="val">{{ $l['qty'] }} unit</div><div class="lab">@ Rp {{ number_format($l['unit'],0,',','.') }}</div></div></div>
      <div class="row"><span class="lab">Diskon</span><span>- Rp {{ number_format($l['disc'],0,',','.') }}</span></div>
      <div class="row"><span class="lab">Subtotal</span><span class="val">Rp {{ number_format($l['sub'],0,',','.') }}</span></div>
    </div>@endforeach
    <div class="row"><span class="lab">Subtotal</span><span>Rp {{ number_format($subtotal,0,',','.') }}</span></div>
    <div class="row"><span class="lab">Ongkos kirim</span><span>Rp {{ number_format($ongkir,0,',','.') }}</span></div>
    <div class="row"><span class="lab">Diskon</span><span>- Rp {{ number_format($diskon,0,',','.') }}</span></div>
    <div class="row tot"><span>Total</span><span>Rp {{ number_format($total,0,',','.') }}</span></div>
    <div class="row"><span class="lab">Dibayar</span><span class="green">Rp {{ number_format($paid,0,',','.') }}</span></div>
    <div class="row"><span class="lab">Sisa</span><span class="{{ $sisa>0?'bad':'green' }}">Rp {{ number_format($sisa,0,',','.') }}</span></div>
  </div>
  @if(count($pays))<div class="card"><div class="t">Riwayat pembayaran</div><div class="scroll">
    @foreach($pays as $p)<div class="row"><div><b>{{ $p['method'] }}</b><div class="lab">{{ $p['date'] }}</div></div><div class="r"><span class="val">Rp {{ number_format($p['amount'],0,',','.') }}</span><div class="lab">{{ $p['status'] }}</div></div></div>@endforeach
  </div></div>@endif
  @if($sisa>0 && !$isCash)
  <div class="card"><div class="t">Kirim bukti transfer</div>
    @if(session('pay_ok'))<div class="ok">{{ session('pay_ok') }}</div>@endif
    @if(session('pay_err'))<div class="err">{{ session('pay_err') }}</div>@endif
    <form method="POST" action="{{ route('payment.submit',$invoice->payment_token) }}" enctype="multipart/form-data">
      @csrf
      <label class="lab">Nominal (Rp)</label><input class="in" type="number" name="amount" min="1" max="{{ $sisa }}" value="{{ $sisa }}" required>
      <div style="height:10px"></div>
      <label class="lab">Bukti (jpg/png/pdf)</label><input class="in" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required>
      <div style="height:12px"></div><button class="btn" type="submit">Kirim bukti</button>
    </form>
  </div>
  @elseif($isCash && $sisa>0)
  <div class="card"><div class="t">Pembayaran tunai</div><p class="lab">Silakan bayar di toko. Staf akan mencatat penerimaan Anda.</p></div>
  @endif
</div></div></body></html>
