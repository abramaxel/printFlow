@props([
    'sisa'   => null,
    'method' => 'transfer',
    'scheme' => 'full',
    'bank'   => null,
    'wa'     => null,
    'dp'     => null,
    'email'  => false,
])
@php
    $isCash = $method === 'cash';
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $hasBank = is_array($bank) && !empty($bank['number']);
@endphp
<div class="cb-wrap">
<style>
.cb-wrap{--cb-ink:#0b3d2e;--cb-lime:#c8ec3f;--cb-paper:#f6faf8;--cb-line:#d7e3e0;--cb-mut:#5b6b66;
  background:#fff;border:1px solid var(--cb-line);border-radius:18px;padding:16px;margin:0 0 14px;
  font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:#12241d}
.cb-wrap *{box-sizing:border-box}
.cb-head{display:flex;align-items:center;gap:10px;margin-bottom:4px}
.cb-ico{width:38px;height:38px;border-radius:12px;background:var(--cb-ink);color:var(--cb-lime);
  display:flex;align-items:center;justify-content:center;flex:none}
.cb-title{font-size:16px;font-weight:800;color:var(--cb-ink);letter-spacing:-.01em}
.cb-sub{font-size:12px;color:var(--cb-mut);margin:2px 0 12px}
.cb-amt{background:linear-gradient(135deg,#0b3d2e,#155a43);color:#fff;border-radius:14px;
  padding:12px 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}
.cb-amt .l{font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:#b9d6cb}
.cb-amt .v{font-size:22px;font-weight:800;color:var(--cb-lime);font-variant-numeric:tabular-nums}
.cb-step{display:flex;gap:12px;padding:11px 0;border-top:1px dashed var(--cb-line)}
.cb-step:first-of-type{border-top:0}
.cb-n{flex:none;width:26px;height:26px;border-radius:50%;background:var(--cb-lime);color:var(--cb-ink);
  font-weight:800;font-size:13px;display:flex;align-items:center;justify-content:center;margin-top:1px}
.cb-b{flex:1;min-width:0}
.cb-t{font-size:14px;font-weight:800;color:var(--cb-ink)}
.cb-d{font-size:12.5px;color:var(--cb-mut);line-height:1.55;margin-top:2px}
.cb-bank{margin-top:8px;background:var(--cb-paper);border:1px solid var(--cb-line);border-radius:12px;padding:10px 12px}
.cb-bank .bn{font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:var(--cb-mut)}
.cb-bank .no{font-size:19px;font-weight:800;color:var(--cb-ink);letter-spacing:.06em;font-variant-numeric:tabular-nums}
.cb-bank .an{font-size:12px;color:var(--cb-mut)}
.cb-copy{margin-top:8px;display:inline-flex;align-items:center;gap:6px;border:1px solid var(--cb-ink);
  background:#fff;color:var(--cb-ink);border-radius:10px;padding:7px 12px;font-size:12px;font-weight:800;cursor:pointer}
.cb-copy:active{transform:scale(.97)}
.cb-note{margin-top:10px;background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:10px 12px;
  font-size:12px;color:#92400e;line-height:1.55}
.cb-help{margin-top:12px;display:flex;align-items:center;justify-content:center;gap:8px;
  background:#25D366;color:#08351b;border-radius:12px;padding:11px;font-size:13px;font-weight:800;text-decoration:none}
.cb-ok{color:#15803d;font-weight:800}
</style>

<div class="cb-head">
  <span class="cb-ico"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h2m4 0h4M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg></span>
  <div>
    <div class="cb-title">Cara bayar pesanan Anda</div>
    <div class="cb-sub">Ikuti {{ $isCash ? '2' : '4' }} langkah singkat di bawah. Tidak perlu menebak-nebak.</div>
  </div>
</div>

@if(!$isCash && $sisa !== null && (float)$sisa > 0)
  <div class="cb-amt">
    <span class="l">Yang harus Anda bayar</span>
    <span class="v">{{ $rp($sisa) }}</span>
  </div>
@endif

@if($isCash)
  <div class="cb-step"><span class="cb-n">1</span><div class="cb-b">
    <div class="cb-t">Datang ke toko Murni Jaya</div>
    <div class="cb-d">Bawa nomor invoice Anda. Toko buka 24 jam, jadi bisa datang kapan saja.</div>
  </div></div>
  <div class="cb-step"><span class="cb-n">2</span><div class="cb-b">
    <div class="cb-t">Bayar di kasir, selesai</div>
    <div class="cb-d">Sebutkan nomor invoice, bayar tunai{{ $sisa !== null ? ' sebesar ' . $rp($sisa) : '' }}. Staf langsung mencatat pembayaran Anda dan pesanan masuk antrean produksi. Anda tidak perlu mengunggah apa pun.</div>
  </div></div>
@else
  <div class="cb-step"><span class="cb-n">1</span><div class="cb-b">
    <div class="cb-t">Siapkan nominal yang tepat</div>
    <div class="cb-d">
      @if($scheme === 'installment')
        Bayar <b>uang muka (DP)</b> dulu{{ $dp ? ' sebesar ' . $rp($dp) : ' sesuai nominal yang disepakati dengan admin' }}.
        Sisanya dibayar nanti sebelum pesanan diambil atau dikirim. Tenang, sisa tagihan selalu terlihat di halaman ini.
      @else
        Transfer <b>tepat {{ $sisa !== null ? $rp($sisa) : 'sesuai total tagihan' }}</b>. Nominal yang sama persis membuat pembayaran Anda lebih cepat dicek admin.
      @endif
    </div>
  </div></div>

  <div class="cb-step"><span class="cb-n">2</span><div class="cb-b">
    <div class="cb-t">Transfer ke rekening Murni Jaya</div>
    <div class="cb-d">Lewat mobile banking, ATM, atau teller bank mana pun.</div>
    @if($hasBank)
      <div class="cb-bank">
        <div class="bn">{{ $bank['name'] ?? 'Bank' }}</div>
        <div class="no">{{ $bank['number'] }}</div>
        <div class="an">a.n. {{ $bank['holder'] ?? 'Murni Jaya' }}</div>
        @if(!$email)
          <button type="button" class="cb-copy" onclick="cbCopy(this,'{{ $bank['number'] }}')">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            Salin nomor rekening</button>
        @endif
      </div>
    @else
      <div class="cb-note">Nomor rekening belum dicantumkan di halaman ini. Ketuk tombol WhatsApp di bawah — admin akan mengirim nomor rekening resmi sebelum Anda transfer.</div>
    @endif
  </div></div>

  <div class="cb-step"><span class="cb-n">3</span><div class="cb-b">
    <div class="cb-t">Kirim bukti transfer Anda</div>
    <div class="cb-d">Foto struk ATM atau screenshot mobile banking yang menunjukkan <b>berhasil</b>. Unggah lewat tombol <b>"Kirim bukti"</b> di halaman ini. Tidak perlu chat manual — bukti Anda langsung masuk ke sistem.</div>
  </div></div>

  <div class="cb-step"><span class="cb-n">4</span><div class="cb-b">
    <div class="cb-t">Tunggu konfirmasi, lalu pesanan jalan</div>
    <div class="cb-d">Admin mencocokkan nominal dan rekening. Begitu cocok, status berubah menjadi <span class="cb-ok">LUNAS</span> dan pesanan Anda langsung masuk antrean produksi. Biasanya kurang dari 15 menit. Anda bisa memantau statusnya di halaman ini kapan saja.</div>
  </div></div>
@endif

@if(!$isCash)
  <div class="cb-note"><b>Belum punya rekening atau mobile banking?</b> Tidak masalah — pilih bayar tunai di toko. Datang kapan saja (buka 24 jam), sebutkan nomor invoice, dan staf yang mencatat pembayaran Anda.</div>
@endif

@if($wa)
  <a class="cb-help" href="https://wa.me/{{ preg_replace('/\D/','',$wa) }}?text={{ urlencode('Halo Admin, saya butuh bantuan pembayaran invoice.') }}" target="_blank" rel="noopener">
    <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18a8 8 0 01-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1112 20zm4.4-5.6c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.2-.6.8-.7.9-.1.2-.3.2-.5.1a6.5 6.5 0 01-3.2-2.8c-.2-.4.2-.4.6-1.2.1-.2 0-.4 0-.5l-.7-1.7c-.2-.4-.4-.4-.5-.4h-.5c-.2 0-.5.1-.7.3-.2.3-.9.9-.9 2.2s.9 2.5 1 2.7c.1.2 1.8 2.8 4.4 3.9 1.6.7 2.2.7 3 .6.6-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1 0-.1-.2-.2-.4-.3z"/></svg>
    Bingung? Tanya admin via WhatsApp</a>
@endif

@if(!$email)
<script>
function cbCopy(btn, text){
  var done = function(){ var o=btn.innerHTML; btn.innerHTML='✓ Tersalin'; setTimeout(function(){btn.innerHTML=o;},1400); };
  if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(done, function(){fallback();}); }
  else fallback();
  function fallback(){ var t=document.createElement('textarea'); t.value=text; t.style.position='fixed'; t.style.opacity='0';
    document.body.appendChild(t); t.select(); try{document.execCommand('copy');}catch(e){} document.body.removeChild(t); done(); }
}
</script>
@endif
</div>
