@php
    $rp = fn ($v) => 'Rp '.number_format((float)$v,0,',','.');
    $T = $tiers[$cur];
    $C = \App\Support\MemberCardSvg::palette($T['key']);
    $resolved = []; $accB = [];
    foreach ($tiers as $tt) {
        $own = array_values(array_filter($tt['benefits'], fn($b) => !str_starts_with($b, 'Semua benefit')));
        $accB = array_values(array_unique(array_merge($accB, $own)));
        $resolved[$tt['key']] = $accB;
    }
    $curBenefits = $resolved[$T['key']];
    $totalB = count($resolved[array_key_last($resolved)]);
    $ic = function (string $n, string $cls='w-5 h-5') {
        $p=[
            'star'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M11.05 3.7c.3-.9 1.6-.9 1.9 0l1.6 4.9 5.1.1c.95 0 1.35 1.2.6 1.75l-4.1 3 1.55 4.9c.3.9-.75 1.65-1.5 1.1L12 16.4l-4.2 3.05c-.75.55-1.8-.2-1.5-1.1l1.55-4.9-4.1-3c-.75-.55-.35-1.75.6-1.75l5.1-.1 1.6-4.9z"/>',
            'crown'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M3 8l4.5 4L12 5l4.5 7L21 8l-1.5 10h-15L3 8z"/>',
            'gem'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12l4 6-10 12L2 9l4-6zM2 9h20M9 3l3 6 3-6M12 21L9 9M12 21l3-12"/>',
            'spark'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M13 2L4.5 13.5H11l-1 8.5L19.5 10H13l0-8z"/>',
            'check'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>',
            'copy'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>',
            'arrowL'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>',
            'arrowR'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>',
            'chevD'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>',
            'lock'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>',
            'wallet'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h2m4 0h4M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/>',
            'clock'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>',
            'box'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
            'mail'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.9 5.3a2 2 0 002.2 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
            'phone'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.3a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.2l-2.26 1.13a11 11 0 005.5 5.5l1.13-2.26a1 1 0 011.2-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.7 21 3 14.3 3 6V5z"/>',
            'pin'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M17.66 16.66L13.4 20.9a2 2 0 01-2.83 0l-4.24-4.24a8 8 0 1111.31 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/>',
            'history'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3M3.05 11a9 9 0 11.5 4m-.5 5v-5h5"/>',
            'gear'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3c.4-1.7 2.9-1.7 3.4 0a1.7 1.7 0 002.6 1.1c1.5-1 3.3.8 2.3 2.3a1.7 1.7 0 001.1 2.6c1.7.4 1.7 2.9 0 3.4a1.7 1.7 0 00-1.1 2.6c1 1.5-.8 3.3-2.3 2.3a1.7 1.7 0 00-2.6 1.1c-.4 1.7-2.9 1.7-3.4 0a1.7 1.7 0 00-2.6-1.1c-1.5 1-3.3-.8-2.3-2.3a1.7 1.7 0 001.1-2.6c-1.7-.4-1.7-2.9 0-3.4a1.7 1.7 0 001.1-2.6c-1-1.5.8-3.3 2.3-2.3a1.7 1.7 0 002.6-1.1zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
            'hand'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M7 11V6a2 2 0 114 0v5m0-3a2 2 0 114 0v3m0-1a2 2 0 114 0v4a8 8 0 01-8 8h-1c-2.8 0-4.5-.86-5.9-2.34l-2.7-3.34a2 2 0 013-2.64L7 15"/>',
        ][$n] ?? '';
        return '<svg class="'.$cls.'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">'.$p.'</svg>';
    };
@endphp

<div class="mp-root" x-data="{ revealed:false, sel:{{ $cur }},
    open(i){ this.sel=i; this.revealed=true; },
    close(){ this.revealed=false; } }">

<style>
html{scrollbar-width:thin;scrollbar-color:#1d6247 #e6efec}
html::-webkit-scrollbar{width:10px;height:10px}
html::-webkit-scrollbar-track{background:#e6efec}
html::-webkit-scrollbar-thumb{background:linear-gradient(#1d6247,#0b3d2e);border-radius:8px}
html::-webkit-scrollbar-thumb:hover{background:#c8ec3f}
.mp-root{--forest:#0b3d2e;--lime:#c8ec3f;--ink:#0f231b;--mut:#5b6b66;--paper:#f7fbf9;--line:#d9e6e1;color:var(--ink);font-family:inherit}
.mp-root [x-cloak]{display:none!important}
.mp-hero{position:relative;overflow:hidden;background:linear-gradient(150deg,#07271c 0%,#0b3d2e 55%,#0e4634 100%)}
.mp-hero:before{content:'';position:absolute;inset:0;background-image:radial-gradient(rgba(200,236,63,.13) 1px,transparent 1.4px);background-size:26px 26px;pointer-events:none}
.mp-wrap{position:relative;max-width:72rem;margin:0 auto;padding:3rem 1.25rem 4.5rem}
@media(min-width:1024px){.mp-wrap{padding:4rem 2rem 5rem}}
.mp-grid{display:grid;gap:2.75rem;align-items:center}
@media(min-width:1024px){.mp-grid{grid-template-columns:1.05fr .95fr}}
.mp-pill{display:inline-flex;align-items:center;gap:.5rem;padding:.45rem .9rem;border-radius:999px;font-size:.72rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase}
.mp-back{background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.22);color:#eafff3;text-decoration:none;transition:.2s}
.mp-back:hover{background:rgba(255,255,255,.18);transform:translateX(-2px)}
.mp-eyebrow{background:rgba(200,236,63,.14);border:1px solid rgba(200,236,63,.4);color:var(--lime)}
.mp-name{font-size:clamp(2.3rem,5vw,3.4rem);font-weight:800;letter-spacing:-.03em;color:#fff;line-height:1.05;margin:.9rem 0 .8rem}
.mp-mailrow{display:flex;flex-wrap:wrap;align-items:center;gap:.7rem;color:#cfe4da;font-size:.95rem}
.mp-copy{display:inline-flex;align-items:center;gap:.4rem;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.22);color:var(--lime);border-radius:.7rem;padding:.42rem .8rem;font-size:.78rem;font-weight:800;cursor:pointer}
.mp-tierbadge{display:inline-flex;align-items:center;padding:.5rem 1.1rem;border-radius:999px;font-size:.8rem;font-weight:900;letter-spacing:.14em;text-transform:uppercase}
.mp-rise{opacity:0;transform:translateY(16px);animation:mpUp .7s cubic-bezier(.22,.9,.26,1) forwards}
.mp-d1{animation-delay:.08s}.mp-d2{animation-delay:.18s}.mp-d3{animation-delay:.3s}
@keyframes mpUp{to{opacity:1;transform:none}}
.mp-atm-stage{max-width:380px;margin-inline:auto;width:100%}
.mp-atm-viewport{position:relative;width:100%;aspect-ratio:1.586/1;border-radius:1.3rem;overflow:hidden;touch-action:pan-y;cursor:grab;outline:none;-webkit-user-select:none;user-select:none;box-shadow:0 26px 55px -20px rgba(0,0,0,.5)}
@supports not (aspect-ratio:1.586/1){.mp-atm-viewport{height:240px}}
.mp-atm-viewport:active{cursor:grabbing}
.mp-atm-viewport:focus-visible{box-shadow:0 0 0 3px rgba(200,236,63,.6)}
.mp-atm-track{display:flex;width:300%;height:100%;will-change:transform}
.mp-atm-slide{flex:0 0 33.3333%;min-width:33.3333%;height:100%;padding:2px}
.mp-atm-card{position:relative;width:100%;height:100%;border-radius:1.3rem;overflow:hidden;box-shadow:inset 0 0 0 1px rgba(255,255,255,.5)}
.mp-hint{display:flex;align-items:center;gap:.35rem;width:max-content;margin:0 auto .55rem;background:rgba(7,32,24,.72);border:1px solid rgba(200,236,63,.45);color:var(--lime);font-size:.6rem;font-weight:800;padding:.26rem .6rem;border-radius:999px;pointer-events:none}
.mp-nav{display:flex;align-items:center;justify-content:center;gap:.85rem;margin-top:1rem}
.mp-dot{display:inline-flex;align-items:center;gap:.4rem;background:none;border:0;cursor:pointer;padding:.25rem .1rem;color:#9fc3b4;font-size:.64rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
.mp-dot i{width:7px;height:7px;border-radius:999px;background:rgba(255,255,255,.3);transition:.3s}
.mp-dot.on{color:var(--lime)}.mp-dot.on i{width:22px;background:var(--lime);box-shadow:0 0 10px rgba(200,236,63,.6)}
.mp-panel{position:relative;z-index:10;max-width:72rem;margin:-2.2rem auto 0;background:var(--paper);border-radius:2rem 2rem 0 0;box-shadow:0 -18px 40px -22px rgba(7,32,24,.35);padding:2rem 1.25rem 3rem}
@media(min-width:640px){.mp-panel{padding:2.4rem 2rem 3.5rem}}
.mp-panelhead{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:1rem;margin-bottom:1.8rem}
.mp-h2{font-size:clamp(1.4rem,3vw,1.9rem);font-weight:800;letter-spacing:-.02em;color:var(--forest)}
.mp-sub{color:var(--mut);font-size:.9rem;margin-top:.25rem}
.mp-gearbtn{display:inline-flex;align-items:center;gap:.5rem;background:var(--lime);color:var(--forest);border-radius:999px;padding:.7rem 1.2rem;font-size:.82rem;font-weight:800;text-decoration:none}
.mp-journey{position:relative;padding:0 .25rem;margin-bottom:2rem}
.mp-jline{position:absolute;left:11%;right:11%;top:22px;height:4px;border-radius:999px;background:#e2ece8}
.mp-jfill{height:100%;border-radius:999px;background:linear-gradient(90deg,#9fb6c6,#a8760a,#7e22ce);transition:width .8s cubic-bezier(.22,.9,.26,1)}
.mp-jgrid{position:relative;display:grid;grid-template-columns:repeat(4,1fr)}
.mp-jnode{background:none;border:0;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:.5rem;padding:.2rem;transition:transform .2s}
.mp-jnode:hover{transform:translateY(-3px)}
.mp-jcircle{width:44px;height:44px;border-radius:50%;background:#fff;border:2.5px solid;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 16px -6px rgba(7,32,24,.25);position:relative;transition:box-shadow .25s,transform .25s}
.mp-jnode.sel .mp-jcircle{box-shadow:0 0 0 5px rgba(200,236,63,.35),0 10px 22px -8px rgba(7,32,24,.4);transform:scale(1.07)}
.mp-jnode.sel .mp-jname{color:var(--forest)}
.mp-jname{font-size:.82rem;font-weight:800}
.mp-jsub{font-size:.54rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#8aa09a}
.mp-jnow{font-size:.56rem;font-weight:900;background:var(--lime);color:var(--forest);border-radius:999px;padding:.18rem .55rem}
.mp-jlock{position:absolute;right:-4px;bottom:-4px;width:17px;height:17px;border-radius:50%;background:#eef2f5;color:#64748b;display:flex;align-items:center;justify-content:center;border:1.5px solid #fff}
.mp-swatch{flex:none;width:48px;height:30px;border-radius:.5rem;box-shadow:inset 0 0 0 1px rgba(0,0,0,.12)}
.mp-tmeta{flex:1;min-width:0}
.mp-tname{font-size:.95rem;font-weight:800}
.mp-treq{font-size:.7rem;color:var(--mut);margin-top:1px}
.mp-badge2{flex:none;font-size:.6rem;font-weight:900;letter-spacing:.06em;text-transform:uppercase;border-radius:999px;padding:.28rem .6rem}
.mp-b-done{background:#dcfce7;color:#14532d}.mp-b-cur{background:var(--lime);color:var(--forest)}
.mp-b-next{background:#dbeafe;color:#1e40af}.mp-b-lock{background:#eef2f5;color:#64748b}
.mp-tick{flex:none;width:17px;height:17px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin-top:1px}
.mp-note{font-size:.72rem;color:var(--mut);line-height:1.55;background:var(--paper);border:1px dashed var(--line);border-radius:.9rem;padding:.8rem .95rem;margin-top:1rem}
.mp-vault{position:relative;min-height:264px;margin-bottom:.4rem}
.mp-cover{position:relative}
.mp-cover-layer{position:absolute;inset:0;border-radius:1.4rem;box-shadow:0 10px 26px -14px rgba(7,32,24,.4)}
.mp-cover-layer.l1{background:linear-gradient(135deg,#f2fbf7,#9fd8c6);transform:translate(7px,12px) rotate(1.1deg)}
.mp-cover-layer.l2{background:linear-gradient(135deg,#fff9e8,#ecc873);transform:translate(-7px,20px) rotate(-1.3deg)}
.mp-cover-in{position:relative;z-index:1;border-radius:1.4rem;padding:1.5rem 1.5rem 1.35rem;color:#eafff3;background:radial-gradient(560px 240px at 90% -20%,rgba(200,236,63,.16),transparent 60%),linear-gradient(140deg,#0b3d2e,#124f3c);box-shadow:0 18px 40px -18px rgba(7,32,24,.55);overflow:hidden}
.mp-cover-in:before{content:'';position:absolute;inset:0;background-image:radial-gradient(rgba(200,236,63,.12) 1px,transparent 1.4px);background-size:22px 22px;pointer-events:none}
.mp-cover-ic{position:relative;width:42px;height:42px;border-radius:14px;background:var(--lime);color:var(--forest);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 20px -8px rgba(200,236,63,.7)}
.mp-cover-t{position:relative;font-size:1.15rem;font-weight:800;margin-top:.8rem}
.mp-cover-d{position:relative;font-size:.85rem;line-height:1.6;color:#b9d6cb;margin:.35rem 0 1rem;max-width:36rem}
.mp-cover-meta{position:relative;display:inline-flex;align-items:center;gap:.4rem;font-size:.66rem;font-weight:900;letter-spacing:.1em;text-transform:uppercase;color:var(--lime);background:rgba(200,236,63,.12);border:1px solid rgba(200,236,63,.35);border-radius:999px;padding:.3rem .7rem;margin-bottom:.9rem}
.mp-cover-pills{position:relative;display:flex;flex-wrap:wrap;gap:.5rem}
.mp-cpill{display:inline-flex;align-items:center;gap:.45rem;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);color:#eafff3;border-radius:999px;padding:.42rem .85rem;font-size:.74rem;font-weight:800;cursor:pointer;transition:background .2s,transform .2s}
.mp-cpill:hover{background:rgba(255,255,255,.18);transform:translateY(-2px)}
.mp-cpill i{width:14px;height:10px;border-radius:3px;box-shadow:inset 0 0 0 1px rgba(0,0,0,.15)}
.mp-detail{background:#fff;border:1.5px solid var(--line);border-radius:1.4rem;padding:1.15rem 1.2rem;box-shadow:0 14px 34px -20px rgba(7,32,24,.4)}
.mp-detail-head{display:flex;align-items:center;gap:.85rem}
.mp-close{flex:none;width:34px;height:34px;border-radius:50%;border:1px solid var(--line);background:var(--paper);color:var(--mut);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:background .2s}
.mp-close:hover{background:#e8f1ed}
.mp-close svg{transform:rotate(180deg)}
.mp-cmp{display:flex;align-items:center;gap:.8rem;flex-wrap:wrap;background:var(--paper);border:1px dashed var(--line);border-radius:1rem;padding:.8rem .95rem;margin:.95rem 0}
.mp-cmp-col{display:flex;flex-direction:column;gap:.1rem;min-width:86px}
.mp-cmp-col .lab{font-size:.56rem;font-weight:900;letter-spacing:.16em;text-transform:uppercase;color:#8aa09a}
.mp-cmp-col b{font-size:1rem;font-weight:800;color:var(--ink)}
.mp-cmp-col .n{font-size:.68rem;color:var(--mut)}
.mp-cmp-vs{font-size:.68rem;font-weight:900;color:#8aa09a;letter-spacing:.1em}
.mp-cmp-delta{margin-left:auto;font-size:.68rem;font-weight:900;border-radius:999px;padding:.34rem .7rem}
.mp-req{display:flex;flex-wrap:wrap;align-items:center;gap:.45rem;margin:-.2rem 0 .9rem}
.mp-req-lab{font-size:.64rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#8aa09a}
.mp-req-chip{font-size:.68rem;font-weight:800;background:#eef2f5;color:#33425a;border-radius:999px;padding:.3rem .65rem}
.mp-req-ok{display:inline-flex;align-items:center;gap:.4rem;font-size:.72rem;font-weight:800;background:#dcfce7;color:#14532d;border-radius:999px;padding:.34rem .7rem}
.mp-dlist{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.55rem}
.mp-dlist li{display:flex;align-items:flex-start;gap:.55rem}
.mp-dtext{flex:1;font-size:.85rem;font-weight:600;color:#2c3f38;line-height:1.4}
.mp-tag{flex:none;font-size:.6rem;font-weight:900;letter-spacing:.06em;text-transform:uppercase;border-radius:999px;padding:.26rem .6rem;margin-top:1px}
.mp-tag-cur{background:var(--lime);color:var(--forest)}
.mp-tag-keep{background:#eef2f5;color:#64748b}
.mp-gained{margin-top:1rem;background:#f2fbf5;border:1px solid #cdeeda;border-radius:1rem;padding:.9rem 1rem}
.mp-gained-t{display:flex;align-items:center;gap:.45rem;font-size:.72rem;font-weight:900;letter-spacing:.1em;text-transform:uppercase;color:#14532d;margin-bottom:.6rem}
.mp-gained ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.5rem}
.mp-gained li{display:flex;align-items:flex-start;gap:.55rem}
.mp-account{margin-top:1.6rem;background:#fff;border:1px solid var(--line);border-radius:1.6rem;padding:1.6rem 1.7rem;box-shadow:0 10px 26px -18px rgba(7,32,24,.25)}
.mp-acc-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:1rem;margin-top:1.1rem}
@media(min-width:1024px){.mp-acc-grid{grid-template-columns:repeat(4,1fr)}}
.mp-stat{background:var(--paper);border:1px solid var(--line);border-radius:1.1rem;padding:.95rem 1.05rem}
.mp-stat .l{display:flex;align-items:center;gap:.45rem;font-size:.6rem;font-weight:900;letter-spacing:.12em;text-transform:uppercase;color:#8aa09a}
.mp-stat .v{font-size:1.2rem;font-weight:800;color:var(--forest);margin-top:.3rem;font-variant-numeric:tabular-nums}
.mp-acc-rows{display:grid;gap:.7rem;margin-top:1.2rem}
@media(min-width:1024px){.mp-acc-rows{grid-template-columns:repeat(3,1fr)}}
.mp-arow{display:flex;gap:.6rem;align-items:flex-start;font-size:.86rem;color:var(--mut)}
.mp-arow b{color:var(--ink);font-weight:700;word-break:break-all}
.mp-acc-actions{display:flex;flex-wrap:wrap;gap:.7rem;margin-top:1.4rem}
.mp-ghostbtn{display:inline-flex;align-items:center;gap:.5rem;border:1.5px solid var(--line);background:#fff;color:var(--forest);border-radius:1rem;padding:.75rem 1.15rem;font-size:.85rem;font-weight:800;text-decoration:none}
.mp-ghostbtn:hover{border-color:var(--forest)}
@media (prefers-reduced-motion:reduce){.mp-rise{animation:none;opacity:1;transform:none}.mp-atm-track{transition:none!important}}
</style>

<section class="mp-hero">
  <div class="mp-wrap"><div class="mp-grid">
    <div>
      <div class="mp-rise" style="display:flex;flex-wrap:wrap;gap:.6rem;align-items:center">
        <a href="{{ $homeUrl }}" class="mp-pill mp-back">{!! $ic('arrowL','w-3.5 h-3.5') !!} Beranda</a>
        <span class="mp-pill mp-eyebrow">Kartu Member Digital</span>
      </div>
      <h1 class="mp-name mp-rise mp-d1">{{ $u->name }}</h1>
      <div class="mp-mailrow mp-rise mp-d2" x-data="{copied:false,copy(){const t='{{ $u->email }}';const ok=()=>{this.copied=true;setTimeout(()=>this.copied=false,1600)};if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t).then(ok,()=>this.fb(t,ok))}else this.fb(t,ok)},fb(t,ok){const a=document.createElement('textarea');a.value=t;a.style.position='fixed';a.style.opacity='0';document.body.appendChild(a);a.select();try{document.execCommand('copy')}catch(e){}document.body.removeChild(a);ok()}}">
        <span>{{ $u->email }}</span>
        <button type="button" class="mp-copy" x-on:click="copy()">{!! $ic('copy','w-3.5 h-3.5') !!}<span x-text="copied?'Tersalin':'Salin'">Salin</span></button>
      </div>
      <div class="mp-rise mp-d3" style="display:flex;flex-wrap:wrap;align-items:center;gap:.8rem;margin-top:1.2rem">
        <span class="mp-tierbadge" style="background:linear-gradient(180deg,{{ $C['pill1'] }} 0%,{{ $C['pill2'] }} 55%,{{ $C['pill3'] }} 100%);color:{{ $C['badgeink'] }};border:1px solid rgba(255,255,255,.9);box-shadow:inset 0 1px 0 rgba(255,255,255,.95),inset 0 -1px 0 rgba(0,0,0,.10),0 6px 16px -8px rgba(0,0,0,.5);text-shadow:0 1px 0 rgba(255,255,255,.6);text-transform:none;letter-spacing:.02em;font-weight:800;font-size:.95rem">{{ $T['label'] }} <span style="font-size:.72em;opacity:.75">&#10022;</span></span>
        <span style="color:#cfe4da;font-size:.88rem">{{ $T['sub'] }} &bull; tier aktif dari database</span>
      </div>
    </div>

    <div class="mp-rise mp-d2">
      <div class="mp-atm-stage" x-data="{i:0,n:3,dx:0,drag:false,sx:0,
          start(e){this.drag=true;this.sx=e.clientX;try{this.$refs.vp.setPointerCapture(e.pointerId)}catch(_){}},
          move(e){if(!this.drag)return;this.dx=e.clientX-this.sx;if((this.i===0&&this.dx>0)||(this.i===this.n-1&&this.dx<0))this.dx*=.35},
          end(){if(!this.drag)return;this.drag=false;const w=this.$refs.vp?this.$refs.vp.offsetWidth:300;const t=w*.2;
            if(this.dx<-t&&this.i<this.n-1)this.i++;else if(this.dx>t&&this.i>0)this.i--;this.dx=0},
          go(k){this.i=Math.max(0,Math.min(this.n-1,k))}}">
        <div class="mp-hint" x-show="i===0" x-transition.opacity>{!! $ic('hand','w-3.5 h-3.5') !!} geser kartu</div>
        <div class="mp-atm-viewport" x-ref="vp" tabindex="0" role="group" aria-label="Kartu member digital, 3 muka"
             x-on:pointerdown="start($event)" x-on:pointermove="move($event)" x-on:pointerup="end()" x-on:pointercancel="end()" x-on:pointerleave="end()"
             x-on:keydown.left="go(i-1)" x-on:keydown.right="go(i+1)">
          <div class="mp-atm-track" :style="{ transform:'translateX(calc('+(-i*33.3333)+'% + '+dx+'px))', transition: drag?'none':'transform .45s cubic-bezier(.22,.9,.26,1)' }">
            <div class="mp-atm-slide"><div class="mp-atm-card">{!! \App\Support\MemberCardSvg::identity($T['key'], $u->name, $u->email, $cardNo, $T['label'], $sinceLabel) !!}</div></div>
            <div class="mp-atm-slide"><div class="mp-atm-card">{!! \App\Support\MemberCardSvg::benefits($T['key'], $T['label'], $T['benefits']) !!}</div></div>
            @php $chips=[]; $chips[]=$remSpend>0 ? 'Kurang '.$rp($remSpend) : '✓ Target belanja'; $chips[]=$remOrders>0 ? $remOrders.' transaksi lagi' : '✓ Target transaksi'; @endphp
            <div class="mp-atm-slide"><div class="mp-atm-card">{!! \App\Support\MemberCardSvg::progress($T['key'], $next['label'] ?? null, $pct, $chips, $T['label']) !!}</div></div>
          </div>
        </div>
        <div class="mp-nav">
          @foreach(['Kartu','Benefit','Progres'] as $di=>$dl)
            <button type="button" class="mp-dot" :class="i==={{ $di }}?'on':''" x-on:click="go({{ $di }})"><i></i><span>{{ $dl }}</span></button>
          @endforeach
        </div>
      </div>
    </div>
  </div></div>
</section>

<section class="mp-panel">
  <div class="mp-panelhead">
    <div><h2 class="mp-h2">Perjalanan Tier Anda</h2><p class="mp-sub">Semakin sering bertransaksi, semakin tinggi tier &amp; keuntungannya.</p></div>
    @if($settingsUrl)<a href="{{ $settingsUrl }}" class="mp-gearbtn">{!! $ic('gear','w-4 h-4') !!} Kelola di Pengaturan {!! $ic('arrowR','w-4 h-4') !!}</a>@endif
  </div>

  <div class="mp-journey">
    <div class="mp-jline"><div class="mp-jfill" style="width:{{ $cur/3*100 }}%"></div></div>
    <div class="mp-jgrid">
      @foreach($tiers as $ti=>$t)
        @php $tc=\App\Support\MemberCardSvg::palette($t['key']); $done=$ti<$cur; $isCur=$ti===$cur;
          $ns=$isCur?'border-color:'.$tc['accent'].';background:'.$tc['btn'].';color:'.$tc['btn_ink']:'border-color:'.$tc['accent'].';color:'.($done?$tc['accent']:'#9db4ad'); @endphp
        <button type="button" class="mp-jnode" :class="revealed && sel==={{ $ti }}?'sel':''" x-on:click="open({{ $ti }})" aria-label="Buka kartu tier {{ $t['label'] }}">
          <span class="mp-jcircle" style="{{ $ns }}">{!! $ic($done?'check':$t['icon'],'w-5 h-5') !!}
            @if($ti>$cur)<span class="mp-jlock">{!! $ic('lock','w-2.5 h-2.5') !!}</span>@endif
          </span>
          <span class="mp-jname" style="{{ $isCur?'':'color:#7d938c' }}">{{ $t['label'] }}</span>
          @if($isCur)<span class="mp-jnow">Saat ini</span>@else<span class="mp-jsub">{{ $t['sub'] }}</span>@endif
        </button>
      @endforeach
    </div>
  </div>

  <div class="mp-vault">
    <div class="mp-cover" x-show="!revealed"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-3">
      <span class="mp-cover-layer l2"></span>
      <span class="mp-cover-layer l1"></span>
      <div class="mp-cover-in">
        <span class="mp-cover-ic">{!! $ic('lock','w-5 h-5') !!}</span>
        <div class="mp-cover-t">Kartu tier masih tertutup</div>
        <p class="mp-cover-d">Ketuk ikon tier pada garis perjalanan di atas. Kartunya akan turun membuka benefit, lengkap dengan perbandingan terhadap tier Anda saat ini — baik tier di atas maupun di bawahnya.</p>
        <span class="mp-cover-meta">{{ count($tiers) }} tier &bull; {{ $totalB }} benefit bertingkat</span>
        <div class="mp-cover-pills">
          @foreach($tiers as $ti=>$t)
            @php $pc=\App\Support\MemberCardSvg::palette($t['key']); @endphp
            <button type="button" class="mp-cpill" x-on:click="open({{ $ti }})">
              <i style="background:{{ $pc['bg'] }}"></i>{{ $t['label'] }}
            </button>
          @endforeach
        </div>
      </div>
    </div>

    @foreach($tiers as $ti=>$t)
      @php
        $tc = \App\Support\MemberCardSvg::palette($t['key']);
        $rb = $resolved[$t['key']];
        $added  = array_values(array_diff($rb, $curBenefits));
        $gained = array_values(array_diff($curBenefits, $rb));
        $state = $ti<$cur?'done':($ti===$cur?'cur':($ti===$cur+1?'next':'lock'));
        $badge = ['done'=>['Tercapai','mp-b-done'],'cur'=>['Tier Anda','mp-b-cur'],'next'=>['Target berikut','mp-b-next'],'lock'=>['Terkunci','mp-b-lock']][$state];
        $delta = $ti>$cur ? '+'.count($added).' benefit baru' : ($ti<$cur ? 'Anda +'.count($gained).' di atas tier ini' : 'Tier aktif Anda');
        $needSpend = max(0, $t['min_spend'] - $spend);
        $needOrders = max(0, $t['min_orders'] - $ordersDone);
      @endphp
      <div class="mp-detail" x-show="revealed && sel==={{ $ti }}" x-cloak
           x-transition:enter="transition ease-out duration-300"
           x-transition:enter-start="opacity-0 -translate-y-3"
           x-transition:enter-end="opacity-100 translate-y-0"
           x-transition:leave="transition ease-in duration-150"
           x-transition:leave-start="opacity-100"
           x-transition:leave-end="opacity-0">
        <div class="mp-detail-head">
          <span class="mp-swatch" style="background:{{ $tc['bg'] }}"></span>
          <span class="mp-tmeta">
            <span class="mp-tname">{{ $t['label'] }} <span style="font-weight:600;color:#8aa09a;font-size:.72rem">&bull; {{ $t['sub'] }}</span></span>
            <span class="mp-treq" style="display:block">{{ $t['req'] }}</span>
          </span>
          <span class="mp-badge2 {{ $badge[1] }}">{{ $badge[0] }}</span>
          <button type="button" class="mp-close" x-on:click="close()" aria-label="Tutup kartu tier">{!! $ic('chevD','w-4 h-4') !!}</button>
        </div>

        <div class="mp-cmp">
          <div class="mp-cmp-col"><span class="lab">Tier Anda</span><b>{{ $T['label'] }}</b><span class="n">{{ count($curBenefits) }} benefit</span></div>
          <span class="mp-cmp-vs">vs</span>
          <div class="mp-cmp-col"><span class="lab">{{ $ti>$cur?'Target':'Tier ini' }}</span><b>{{ $t['label'] }}</b><span class="n">{{ count($rb) }} benefit</span></div>
          <span class="mp-cmp-delta" style="{{ $ti>$cur ? 'background:'.$tc['edge'].';color:'.$tc['accent'] : ($ti<$cur ? 'background:#dcfce7;color:#14532d' : 'background:var(--lime);color:var(--forest)') }}">{{ $delta }}</span>
        </div>

        @if($ti > $cur)
          <div class="mp-req">
            @if($needSpend <= 0 && $needOrders <= 0)
              <span class="mp-req-ok">{!! $ic('check','w-3.5 h-3.5') !!} Syarat terpenuhi — menunggu aktivasi tim Murni Jaya</span>
            @else
              <span class="mp-req-lab">Sisa syarat</span>
              @if($needSpend > 0)<span class="mp-req-chip">Belanja {{ $rp($needSpend) }} lagi</span>@endif
              @if($needOrders > 0)<span class="mp-req-chip">{{ $needOrders }} transaksi lagi</span>@endif
            @endif
          </div>
        @endif

        <ul class="mp-dlist">
          @foreach($rb as $b)
            @php
              $inCur = in_array($b, $curBenefits, true);
              if ($ti === $cur) { $tag='Aktif'; $cls='mp-tag-cur'; $sty=''; }
              elseif ($ti > $cur) { $tag=$inCur?'Tetap':'+ Baru'; $cls=$inCur?'mp-tag-keep':''; $sty=$inCur?'':'background:'.$tc['edge'].';color:'.$tc['accent']; }
              else { $tag='Masih aktif'; $cls='mp-tag-keep'; $sty=''; }
            @endphp
            <li>
              <span class="mp-tick" style="background:{{ $tc['edge'] }};color:{{ $tc['accent'] }}">{!! $ic('check','w-2.5 h-2.5') !!}</span>
              <span class="mp-dtext">{{ $b }}</span>
              <span class="mp-tag {{ $cls }}" style="{{ $sty }}">{{ $tag }}</span>
            </li>
          @endforeach
        </ul>

        @if($ti < $cur && count($gained))
          <div class="mp-gained">
            <div class="mp-gained-t">{!! $ic('spark','w-4 h-4') !!} Yang sudah Anda nikmati di luar tier ini</div>
            <ul>
              @foreach($gained as $g)
                <li><span class="mp-tick" style="background:#dcfce7;color:#14532d">{!! $ic('check','w-2.5 h-2.5') !!}</span><span class="mp-dtext">{{ $g }}</span><span class="mp-tag mp-tag-cur">Sudah aktif</span></li>
              @endforeach
            </ul>
          </div>
        @endif
      </div>
    @endforeach
  </div>

  <p class="mp-note">Progres dihitung dari <b>total belanja terverifikasi</b> dan <b>pesanan selesai</b> — cukup capai salah satu target. Setelah tercapai, tier baru diaktifkan tim Murni Jaya dan kartu Anda otomatis berganti warna.</p>

  <div class="mp-account">
    <span style="font-size:.62rem;font-weight:900;letter-spacing:.24em;text-transform:uppercase;color:#8aa09a">Ringkasan Akun</span>
    <div class="mp-acc-grid">
      <div class="mp-stat"><span class="l">{!! $ic('clock','w-3.5 h-3.5') !!} Bergabung</span><div class="v">{{ $sinceLabel }}</div></div>
      <div class="mp-stat"><span class="l">{!! $ic('check','w-3.5 h-3.5') !!} Transaksi Selesai</span><div class="v">{{ $ordersDone }}</div></div>
      <div class="mp-stat"><span class="l">{!! $ic('wallet','w-3.5 h-3.5') !!} Total Belanja</span><div class="v">{{ $rp($spend) }}</div></div>
      <div class="mp-stat"><span class="l">{!! $ic('box','w-3.5 h-3.5') !!} Pesanan Aktif</span><div class="v">{{ $ordersActive }}</div></div>
    </div>
    <div class="mp-acc-rows">
      <div class="mp-arow">{!! $ic('mail','w-4 h-4') !!}<span>Email<br><b>{{ $u->email }}</b></span></div>
      <div class="mp-arow">{!! $ic('phone','w-4 h-4') !!}<span>WhatsApp<br><b>{{ $u->phone ?: 'Belum diisi' }}</b></span></div>
      <div class="mp-arow">{!! $ic('pin','w-4 h-4') !!}<span>Alamat<br><b>{{ $u->address ?: 'Belum diisi' }}</b></span></div>
    </div>
    <div class="mp-acc-actions">
      @if($historyUrl)<a href="{{ $historyUrl }}" class="mp-ghostbtn">{!! $ic('history','w-4 h-4') !!} Lihat Riwayat Pesanan</a>@endif
      @if($settingsUrl)<a href="{{ $settingsUrl }}" class="mp-ghostbtn">{!! $ic('gear','w-4 h-4') !!} Pengaturan Akun</a>@endif
    </div>
  </div>
</section>
</div>
