<div class="sw-wrap">
<style>
.sw-wrap{max-width:520px;margin:0 auto;padding:0 0 104px;color:#0f172a;font-size:15px}
.sw-wrap *{box-sizing:border-box}
.sw-hero{background:linear-gradient(135deg,#0b3d2e,#124f3c);color:#fff;padding:18px;border-radius:0 0 22px 22px}
.sw-eyebrow{font-size:10px;letter-spacing:.22em;text-transform:uppercase;color:#c8ec3f;font-weight:800}
.sw-no{font-size:22px;font-weight:800;margin:4px 0 2px}
.sw-sub{font-size:12px;color:#b9d6cb}
.sw-pill{display:inline-block;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:800;margin-top:8px}
.sw-ready{background:#c8ec3f;color:#0b3d2e}.sw-run{background:#f59e0b;color:#3b2506}
.sw-qc{background:#a78bfa;color:#2e1065}.sw-ship{background:#38bdf8;color:#082f49}
.sw-done{background:#86efac;color:#14532d}.sw-wait,.sw-off{background:#e2e8f0;color:#334155}
.sw-body{padding:14px}
.sw-card{background:#fff;border:1px solid #d7e3e0;border-radius:18px;padding:14px;margin-bottom:12px}
.sw-t{font-size:10px;letter-spacing:.16em;text-transform:uppercase;color:#64748b;font-weight:800;margin-bottom:8px}
.sw-bound{background:#fffbeb;border:1px solid #fde68a;border-radius:14px;padding:10px 12px;font-size:12px;color:#92400e;margin-bottom:12px;line-height:1.5}
.sw-cta{display:flex;align-items:center;justify-content:space-between;gap:10px;background:#0b3d2e;color:#c8ec3f;border-radius:16px;padding:15px 16px;text-decoration:none;font-weight:800;font-size:15px;margin-bottom:12px}
.sw-cta small{display:block;color:#b9d6cb;font-weight:600;font-size:11px;margin-top:2px}
.sw-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.sw-lab{font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:.08em}
.sw-val{font-size:15px;font-weight:800;color:#0b3d2e;margin-top:2px}
.sw-bad{color:#b91c1c}.sw-warn{color:#b45309}
.sw-mono{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px;color:#475569}
.sw-bar{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #d7e3e0;padding:8px 12px calc(8px + env(safe-area-inset-bottom));max-width:520px;margin:0 auto}
.sw-bar-note{font-size:10px;color:#64748b;text-align:center;margin-bottom:6px}
.sw-bar-row{display:flex;gap:8px}
.sw-btn{flex:1;border:0;border-radius:13px;padding:12px 10px;font-size:13px;font-weight:800;cursor:pointer}
.sw-primary{background:#0b3d2e;color:#c8ec3f}.sw-lime{background:#c8ec3f;color:#0b3d2e}
.sw-ghost{background:#eef4f2;color:#0b3d2e;border:1px solid #d7e3e0}
.sw-warnbtn{background:#fff7ed;color:#9a3412;border:1px solid #fed7aa}
.sw-flash{border-radius:14px;padding:10px 12px;font-size:13px;font-weight:700;margin-bottom:12px}
.sw-flash-ok{background:#dcfce7;color:#14532d;border:1px solid #86efac}
.sw-flash-err{background:#fee2e2;color:#7f1d1d;border:1px solid #fca5a5}
.sw-live{background:#0b3d2e;color:#fff;border-radius:18px;padding:14px;margin-bottom:12px}
.sw-live .sw-t{color:#c8ec3f}
.sw-chain{border-left:2px solid #c8ec3f;padding-left:10px;margin-left:4px}
.sw-chain-i{position:relative;padding:6px 0;font-size:13px}
.sw-chain-i:before{content:'';position:absolute;left:-15px;top:11px;width:8px;height:8px;border-radius:50%;background:#0b3d2e;border:2px solid #c8ec3f}
.sw-ev{display:flex;gap:8px;padding:7px 0;border-bottom:1px dashed #e2e8f0;font-size:13px}
.sw-tag{font-size:10px;font-weight:800;padding:2px 7px;border-radius:999px;background:#eef4f2;color:#0b3d2e;white-space:nowrap}
.sw-scroll{max-height:190px;overflow-y:auto;scrollbar-width:thin;scrollbar-color:#1d6247 #e2edf0}
.sw-scroll::-webkit-scrollbar{width:8px}
.sw-scroll::-webkit-scrollbar-track{background:#e2edf0;border-radius:8px}
.sw-scroll::-webkit-scrollbar-thumb{background:#1d6247;border-radius:8px}
.sw-sel,.sw-in{width:100%;border:1px solid #d7e3e0;border-radius:12px;padding:11px;font-size:14px;font-family:inherit;background:#fff}
.sw-modal{position:fixed;inset:0;background:rgba(11,61,46,.55);display:flex;align-items:flex-end;justify-content:center;z-index:60}
.sw-sheet{background:#fff;width:100%;max-width:520px;border-radius:22px 22px 0 0;padding:18px}
.sw-link{display:block;text-align:center;font-size:13px;font-weight:700;color:#0b3d2e;text-decoration:none;padding:9px}
</style>

<div class="sw-hero">
  <div class="sw-eyebrow">Kartu Kerja · Absen & Jejak</div>
  <div class="sw-no">{{ $o->spk_number }}</div>
  <div class="sw-sub">{{ $o->invoice_number }} · {{ $o->user->name ?? 'Pelanggan' }} · {{ $totalQty }} unit</div>
  <span class="sw-pill sw-{{ $stage[1] }}">{{ $stage[0] }}</span>
</div>

<div class="sw-body">
  <div class="sw-bound">
    Kartu ini untuk <b>absen waktu & lapor kendala</b>. Detail proses, bahan, dan tagihan ada di <b>kartu invoice</b> pada aplikasi — tombol di bawah membawa Anda ke sana.
  </div>

  @if(session('sw_ok'))<div class="sw-flash sw-flash-ok">{{ session('sw_ok') }}</div>@endif
  @if(session('sw_error'))<div class="sw-flash sw-flash-err">{{ session('sw_error') }}</div>@endif

  @if($processUrl)
    <a class="sw-cta" href="{{ $processUrl }}">
      <span>Lihat proses di Antrian Produksi<small>Kartu invoice ini di lantai produksi — tahap, bahan, aksi</small></span>
      <span style="font-size:20px">→</span>
    </a>
  @endif

  @if($session)
    <div class="sw-live">
      <div class="sw-t">Absen berjalan</div>
      <div style="font-size:18px;font-weight:800">{{ $session['who'] }}@if($session['mine']) <span style="font-size:12px;color:#c8ec3f">(Anda)</span>@endif</div>
      <div style="font-size:12px;color:#b9d6cb;margin-top:2px">Sejak {{ $session['since'] }} · {{ $session['mins'] }} menit</div>
    </div>
  @endif

  @if(count($batchList) > 1)
  <div class="sw-card">
    <div class="sw-t">Batch yang Anda pegang (untuk absen)</div>
    <select class="sw-sel" wire:model.live="batchId">
      @foreach($batchList as $b)
        <option value="{{ $b['id'] }}">{{ $b['code'] }} · {{ $b['qty'] }} unit · {{ $b['status'] }}@if($b['cycle']) · siklus {{ $b['cycle'] }}@endif</option>
      @endforeach
    </select>
  </div>
  @endif

  <div class="sw-card">
    <div class="sw-t">Konteks</div>
    <div class="sw-grid">
      <div><div class="sw-lab">Diterbitkan</div><div class="sw-val">{{ $issuedAt }}</div></div>
      <div><div class="sw-lab">Deadline</div>
        <div class="sw-val {{ $daysLeft !== null && $daysLeft < 0 ? 'sw-bad' : ($daysLeft !== null && $daysLeft <= 2 ? 'sw-warn' : '') }}">{{ $deadline ?? 'Tanpa deadline' }}</div>
        @if($daysLeft !== null)<div class="sw-lab">{{ $daysLeft < 0 ? 'lewat '.abs($daysLeft).' hari' : ($daysLeft === 0 ? 'hari ini' : $daysLeft.' hari lagi') }}</div>@endif
      </div>
      <div><div class="sw-lab">Konfirmasi bahan oleh</div><div class="sw-val">{{ $issuer }}</div></div>
      <div><div class="sw-lab">Cetakan ke</div><div class="sw-val">{{ $prints }} · asli</div></div>
    </div>
  </div>

  <div class="sw-card">
    <div class="sw-t">Rantai pelaku</div>
    <div class="sw-chain">
      @foreach($chain as $k)<div class="sw-chain-i"><b>{{ $k['who'] }}</b> <span class="sw-lab">· {{ $k['at'] }}</span><div>{{ $k['label'] }}</div></div>@endforeach
    </div>
  </div>

  <div class="sw-card">
    <div class="sw-t">Jejak kartu</div>
    <div class="sw-scroll">
      @forelse($events as $e)
        <div class="sw-ev">
          <span class="sw-tag">{{ ['view'=>'pindai','start'=>'absen mulai','finish'=>'absen selesai','handover'=>'serah terima','incident'=>'kendala'][$e['action']] ?? $e['action'] }}</span>
          <div style="flex:1"><b>{{ $e['who'] }}</b> <span class="sw-lab">· {{ $e['at'] }} · {{ $e['device'] }}</span>
            @if($e['note'])<div style="color:#475569">{{ $e['note'] }}</div>@endif</div>
        </div>
      @empty<div class="sw-lab">Belum ada jejak.</div>@endforelse
    </div>
  </div>

  @if($pdfUrl)<a class="sw-link" href="{{ $pdfUrl }}" target="_blank">Unduh SPK PDF (A5) →</a>@endif
</div>

<div class="sw-bar">
  <div class="sw-bar-note">Absen waktu saja · tidak memotong stok & tidak mengubah tahap</div>
  <div class="sw-bar-row">
    @if(!$session)
      <button class="sw-btn sw-lime" wire:click="start">Absen mulai</button>
    @elseif($session['mine'])
      <button class="sw-btn sw-primary" wire:click="finish">Absen selesai</button>
    @else
      <button class="sw-btn sw-lime" wire:click="openHandover">Serah terima</button>
    @endif
    <button class="sw-btn sw-warnbtn" wire:click="openIncident">Lapor kendala</button>
  </div>
</div>

@if($showHandover)
  <div class="sw-modal" wire:click.self="closeHandover">
    <div class="sw-sheet">
      <div class="sw-t">Serah terima sesi</div>
      <div class="sw-lab" style="margin-bottom:8px">Dipegang {{ $session['who'] ?? 'staf lain' }} sejak {{ $session['since'] ?? '-' }}.</div>
      <textarea class="sw-in" rows="3" wire:model="handoverNote" placeholder="Alasan: pergantian shift..."></textarea>
      @error('handoverNote')<div class="sw-flash sw-flash-err" style="margin-top:8px">{{ $message }}</div>@enderror
      <div style="display:flex;gap:8px;margin-top:12px">
        <button class="sw-btn sw-ghost" wire:click="closeHandover">Batal</button>
        <button class="sw-btn sw-primary" wire:click="submitHandover">Terima sesi</button>
      </div>
    </div>
  </div>
@endif

@if($showIncident)
  <div class="sw-modal" wire:click.self="closeIncident">
    <div class="sw-sheet">
      <div class="sw-t">Lapor kendala</div>
      <select class="sw-in" wire:model="incidentReason" style="margin-bottom:10px">
        <option value="mesin">Mesin bermasalah</option>
        <option value="bahan">Bahan kurang / cacat</option>
        <option value="desain">File / desain tidak sesuai</option>
        <option value="lainnya">Lainnya</option>
      </select>
      <textarea class="sw-in" rows="3" wire:model="incidentNote" placeholder="Ceritakan singkat kejadiannya..."></textarea>
      @error('incidentNote')<div class="sw-flash sw-flash-err" style="margin-top:8px">{{ $message }}</div>@enderror
      <div style="display:flex;gap:8px;margin-top:12px">
        <button class="sw-btn sw-ghost" wire:click="closeIncident">Batal</button>
        <button class="sw-btn sw-primary" wire:click="submitIncident">Kirim laporan</button>
      </div>
    </div>
  </div>
@endif
</div>
