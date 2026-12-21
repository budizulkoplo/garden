<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#087f5b">
    <link rel="manifest" href="{{ request()->getBaseUrl() }}/employee-mobile.webmanifest">
    <link rel="apple-touch-icon" href="{{ request()->getBaseUrl() }}/employee-mobile-icons/icon-192.png">
    <title>@yield('title', 'Garden Mobile')</title>
    <link rel="icon" type="image/png" href="{{ asset('logo-garden.png') }}">
    <style>
        :root{--green:#087f5b;--green-dark:#075d46;--green-soft:#eaf7f0;--ink:#1d352c;--muted:#75877e;--line:#e6eee9;--surface:#fff;--page:#f3f7f4;--gold:#ffed9b;--red:#bd4650}
        *{box-sizing:border-box}
        html{min-height:100%;background:var(--page)}
        body{min-height:100vh;margin:0;color:var(--ink);background:var(--page);font-family:Arial,sans-serif;font-size:14px}
        button,input,select,textarea{font:inherit}
        a{color:var(--green);text-decoration:none}
        .mobile-shell{width:min(100%,560px);min-height:100vh;margin:0 auto;background:var(--page);padding-bottom:calc(76px + env(safe-area-inset-bottom))}
        .mobile-topbar{position:sticky;top:0;z-index:5;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 18px;background:var(--green);color:#fff;box-shadow:0 3px 14px rgba(4,70,50,.15)}
        .mobile-brand{display:flex;align-items:center;gap:10px;min-width:0}
        .mobile-brand img{width:38px;height:38px;border-radius:11px;background:#fff;object-fit:contain}
        .mobile-brand strong,.mobile-brand small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .mobile-brand strong{font-size:15px}
        .mobile-brand small{margin-top:3px;color:#d9f3e7;font-size:11px}
        .mobile-logout{padding:8px 10px;border:1px solid rgba(255,255,255,.35);border-radius:9px;background:transparent;color:#fff;font-size:11px;font-weight:700}
        .mobile-content{padding:16px}
        .mobile-page-heading{margin:2px 2px 14px}
        .mobile-page-heading h1{margin:0;color:var(--ink);font-size:21px;font-weight:800}
        .mobile-page-heading p{margin:5px 0 0;color:var(--muted);font-size:12px;line-height:1.5}
        .mobile-card{margin-bottom:13px;padding:15px;border:1px solid var(--line);border-radius:15px;background:var(--surface);box-shadow:0 4px 14px rgba(24,62,46,.04)}
        .mobile-card-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
        .mobile-card-heading h2{margin:0;font-size:14px;font-weight:800}
        .mobile-card-heading small{color:var(--muted);font-size:11px}
        .mobile-pill{display:inline-flex;align-items:center;padding:5px 8px;border-radius:999px;background:var(--green-soft);color:var(--green);font-size:10px;font-weight:700}
        .mobile-pill.is-pending{background:#fff5d5;color:#8a6500}
        .mobile-pill.is-rejected{background:#fff0f1;color:var(--red)}
        .mobile-pill.is-paid{background:#e8f7ed;color:#267747}
        .mobile-alert{margin:0 0 12px;padding:11px 12px;border:1px solid transparent;border-radius:10px;font-size:12px;line-height:1.45}
        .mobile-alert-success{border-color:#bfe7ce;background:#edf9f1;color:#286341}
        .mobile-alert-error{border-color:#f0c7ca;background:#fff1f2;color:#963941}
        .mobile-form-group{margin-bottom:12px}
        .mobile-form-group label{display:block;margin-bottom:6px;color:#51665c;font-size:12px;font-weight:700}
        .mobile-input{display:block;width:100%;min-height:43px;padding:10px 11px;border:1px solid #dce8e1;border-radius:9px;background:#fff;color:var(--ink)}
        .mobile-input:focus{outline:0;border-color:var(--green);box-shadow:0 0 0 3px rgba(8,127,91,.1)}
        textarea.mobile-input{min-height:88px;resize:vertical}
        .mobile-button{display:inline-flex;min-height:44px;align-items:center;justify-content:center;gap:7px;padding:10px 14px;border:0;border-radius:10px;background:var(--green);color:#fff;text-align:center;font-size:12px;font-weight:800;cursor:pointer}
        .mobile-button:disabled{opacity:.6;cursor:wait}
        .mobile-button-block{width:100%}
        .mobile-button-secondary{border:1px solid var(--line);background:#fff;color:var(--ink)}
        .mobile-button-gold{background:#f5c842;color:#493700}
        .mobile-help{display:block;margin-top:8px;color:var(--muted);font-size:11px;line-height:1.5}
        .mobile-status-box{margin:9px 0 0;padding:9px 10px;border-radius:8px;background:#f3f7f4;color:#60766a;font-size:11px;line-height:1.4}
        .mobile-status-box:empty{display:none}
        .mobile-stat-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-bottom:13px}
        .mobile-stat{padding:13px;border:1px solid var(--line);border-radius:13px;background:#fff}
        .mobile-stat small,.mobile-stat strong{display:block}
        .mobile-stat small{margin-bottom:6px;color:var(--muted);font-size:10px}
        .mobile-stat strong{color:var(--green-dark);font-size:16px}
        .mobile-row{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #f0f3f1}
        .mobile-row:last-child{padding-bottom:0;border-bottom:0}
        .mobile-row-copy{min-width:0}
        .mobile-row-copy strong,.mobile-row-copy small{display:block}
        .mobile-row-copy strong{overflow-wrap:anywhere;font-size:12px;line-height:1.45}
        .mobile-row-copy small{margin-top:3px;color:var(--muted);font-size:11px;line-height:1.45}
        .mobile-meta{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:10px 0}
        .mobile-meta div{padding:9px;border-radius:9px;background:#f6f9f7}
        .mobile-meta small,.mobile-meta strong{display:block}
        .mobile-meta small{color:var(--muted);font-size:10px}
        .mobile-meta strong{margin-top:4px;font-size:12px}
        .mobile-item-list{display:grid;gap:5px;margin:9px 0 0;padding:0;list-style:none}
        .mobile-item-list li{display:flex;justify-content:space-between;gap:8px;padding:7px 8px;border-radius:8px;background:#f7faf8;color:#344a3f;font-size:11px}
        .mobile-empty{padding:18px 10px;color:var(--muted);text-align:center;font-size:12px;line-height:1.5}
        .mobile-nav{position:fixed;right:0;bottom:0;left:0;z-index:10;display:grid;width:min(100%,560px);grid-template-columns:repeat(5,minmax(0,1fr));margin:0 auto;padding:7px 5px calc(7px + env(safe-area-inset-bottom));border-top:1px solid var(--line);background:rgba(255,255,255,.97);box-shadow:0 -4px 14px rgba(20,54,39,.06)}
        .mobile-nav a{display:flex;min-width:0;flex-direction:column;align-items:center;gap:3px;padding:5px 2px;border-radius:8px;color:#77877f;text-align:center;font-size:9px;font-weight:700}
        .mobile-nav a span:first-child{display:grid;width:23px;height:20px;place-items:center;border-radius:7px;background:#f0f4f1;color:#60756a;font-size:9px}
        .mobile-nav a.is-active{color:var(--green)}
        .mobile-nav a.is-active span:first-child{background:var(--green-soft);color:var(--green)}
        .mobile-pagination{display:flex;justify-content:space-between;gap:10px;margin:12px 0;font-size:12px}
        .mobile-pagination nav{width:100%}
        .mobile-pagination svg{width:15px}
        .mobile-print-actions{display:flex;gap:8px;margin-bottom:12px}
        .mobile-print-actions .mobile-button{flex:1}
        @media(min-width:700px){body{padding:20px 0}.mobile-shell{min-height:calc(100vh - 40px);overflow:hidden;border:1px solid #e8efeb;border-radius:20px;box-shadow:0 12px 40px rgba(26,65,48,.08)}.mobile-topbar{position:relative}.mobile-nav{bottom:20px;border-radius:0 0 20px 20px}}
        @media print{body,.mobile-shell{width:100%;min-height:0;margin:0;padding:0;background:#fff;box-shadow:none;border:0}.mobile-topbar,.mobile-nav,.mobile-pwa-install,.mobile-print-actions{display:none!important}.mobile-content{padding:0}.mobile-card{box-shadow:none}}
        :root{--green:#047857;--green-dark:#065f46;--green-soft:#e4f7ef;--ink:#17372d;--muted:#75877f;--line:#e4eee8;--page:#f4f9f6;--surface:#fff;--red:#c2414b}
        body{background:linear-gradient(180deg,#edf8f2 0,#f6faf8 260px,#f6faf8 100%);font-family:Inter,"Segoe UI",Arial,sans-serif}
        .mobile-shell{width:min(100%,520px);background:#f6faf8}
        .mobile-topbar{min-height:62px;padding:11px 18px;background:linear-gradient(115deg,#065f46,#07845f);box-shadow:0 5px 18px rgba(6,95,70,.15)}
        .mobile-brand img{width:37px;height:37px;border:1px solid rgba(255,255,255,.3);border-radius:12px}
        .mobile-brand strong{letter-spacing:.15px}
        .mobile-brand small{color:#d8f6e8}
        .mobile-logout{border-radius:999px;background:rgba(255,255,255,.1);font-size:11px}
        .mobile-content{padding:18px 16px 28px}
        .mobile-page-heading{margin:2px 2px 16px}
        .mobile-page-heading h1{color:#153d30;font-size:23px;letter-spacing:-.4px}
        .mobile-page-heading p{font-size:12px}
        .mobile-card{padding:16px;border-color:#e7f0eb;border-radius:17px;box-shadow:0 7px 22px rgba(18,73,51,.055)}
        .mobile-card-heading h2{color:#193d31;font-size:14px}
        .mobile-pill{padding:6px 10px;background:#e6f7ef;color:#08734f}
        .mobile-input{min-height:46px;border-color:#dbe9e1;border-radius:11px;background:#fcfefd}
        .mobile-input:focus{border-color:#079568;box-shadow:0 0 0 3px rgba(7,149,104,.12)}
        .mobile-button{min-height:47px;border-radius:12px;background:linear-gradient(115deg,#04966a,#08764f);box-shadow:0 6px 14px rgba(4,125,83,.15)}
        .mobile-button-secondary{background:#fff;color:#36574a;box-shadow:none}
        .mobile-button-gold{background:linear-gradient(115deg,#f3c94c,#e9af21);color:#493700;box-shadow:0 6px 14px rgba(190,142,24,.13)}
        .mobile-status-box{border:1px solid #e6efe9;background:#f8fbf9}
        .mobile-stat{border-color:#e7f0eb;border-radius:15px;box-shadow:0 5px 16px rgba(19,70,50,.04)}
        .mobile-stat strong{color:#087b55}
        .mobile-row{border-color:#edf2ef}
        .mobile-item-list li{border:1px solid #edf3ef;background:#f8fbf9}
        .mobile-nav{padding:8px 7px calc(8px + env(safe-area-inset-bottom));border-color:#e7efea;background:rgba(255,255,255,.97);box-shadow:0 -6px 20px rgba(25,65,47,.07);backdrop-filter:blur(16px)}
        .mobile-nav a{gap:4px;padding:5px 2px;color:#85948d;font-size:9px}
        .mobile-nav a svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .mobile-nav a.is-active{color:#047857}
        .mobile-nav a.is-active svg{stroke-width:2.2}
        .mobile-topbar-actions{display:flex;flex:0 0 auto;align-items:center;gap:7px}
        .mobile-topbar-actions form{margin:0}
        .mobile-pwa-install{display:inline-flex;min-height:34px;align-items:center;justify-content:center;gap:5px;padding:7px 9px;border:1px solid rgba(255,255,255,.35);border-radius:999px;background:rgba(255,255,255,.1);color:#fff;font-size:10px;font-weight:700;white-space:nowrap;cursor:pointer}
        .mobile-pwa-install[hidden]{display:none}
        .mobile-pwa-install svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .mobile-install-help{margin:0;padding:10px 16px;background:#fff8df;color:#72520a;font-size:11px;line-height:1.5}
        .mobile-install-help[hidden]{display:none}
        .mobile-dashboard-hero{position:relative;overflow:hidden;margin:-18px -16px 16px;padding:22px 19px 19px;border-radius:0 0 25px 25px;background:linear-gradient(135deg,#087d59 0%,#05966b 58%,#13aa78 100%);color:#fff;box-shadow:0 12px 24px rgba(2,106,72,.19)}
        .mobile-dashboard-hero:before,.mobile-dashboard-hero:after{position:absolute;right:-46px;width:190px;height:190px;border:1px solid rgba(255,255,255,.12);border-radius:50%;content:"";pointer-events:none}
        .mobile-dashboard-hero:before{top:-92px}
        .mobile-dashboard-hero:after{top:-61px;right:-19px;width:135px;height:135px}
        .mobile-hero-topline,.mobile-hero-summary,.mobile-hero-attendance{position:relative;z-index:1}
        .mobile-hero-topline{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
        .mobile-hero-eyebrow{display:block;color:#c9f3df;font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase}
        .mobile-dashboard-hero h1{margin:9px 0 4px;color:#fff;font-size:24px;line-height:1.16;letter-spacing:-.55px}
        .mobile-dashboard-hero p{margin:0;color:#d9f7e9;font-size:11px;line-height:1.5}
        .mobile-hero-avatar{display:grid;width:44px;height:44px;flex:0 0 44px;place-items:center;border:1px solid rgba(255,255,255,.45);border-radius:15px;background:rgba(255,255,255,.16);color:#fff;font-size:17px;font-weight:800}
        .mobile-hero-attendance{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:18px;padding:13px;border:1px solid rgba(255,255,255,.2);border-radius:16px;background:rgba(0,66,45,.22);backdrop-filter:blur(8px)}
        .mobile-hero-clock-label,.mobile-hero-date{display:block;color:#d3f4e3;font-size:10px}
        .mobile-hero-clock{display:block;margin:2px 0;font-size:27px;font-weight:800;line-height:1.1;letter-spacing:.3px;font-variant-numeric:tabular-nums}
        .mobile-hero-status{display:grid;justify-items:end;gap:8px}
        .mobile-hero-status .mobile-pill{background:#dff9ea;color:#087348}
        .mobile-hero-action{display:inline-flex;align-items:center;gap:5px;color:#fff;font-size:10px;font-weight:800}
        .mobile-shortcut-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0 0 15px}
        .mobile-shortcut{display:flex;min-width:0;min-height:83px;flex-direction:column;align-items:center;justify-content:center;gap:8px;padding:10px 4px;border:1px solid #e6efe9;border-radius:14px;background:#fff;color:#315247;text-align:center;box-shadow:0 4px 13px rgba(21,72,50,.04)}
        .mobile-shortcut-icon{display:grid;width:34px;height:34px;place-items:center;border-radius:11px;background:#e7f7ef;color:#07835b}
        .mobile-shortcut-icon svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .mobile-shortcut strong{font-size:9px;line-height:1.25}
        .mobile-dashboard-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:14px}
        .mobile-dashboard-stat{min-width:0;padding:11px 9px;border:1px solid #e6efe9;border-radius:13px;background:#fff}
        .mobile-dashboard-stat small,.mobile-dashboard-stat strong{display:block}
        .mobile-dashboard-stat small{color:#7a8a82;font-size:9px;line-height:1.35}
        .mobile-dashboard-stat strong{margin-top:5px;color:#0b7653;font-size:15px;line-height:1.15}
        .mobile-dashboard-stat.is-blue strong{color:#2c73aa}
        .mobile-dashboard-stat.is-orange strong{color:#bf7b1d}
        .mobile-attendance-visual{display:grid;justify-items:center;padding:11px 6px 15px;text-align:center}
        .mobile-attendance-ring{display:grid;width:112px;height:112px;place-items:center;margin-bottom:11px;border:8px solid #d6f5e8;border-right-color:#20bd83;border-bottom-color:#078858;border-radius:50%;background:radial-gradient(circle,#fff 0 60%,#e9fbf3 61%);box-shadow:0 4px 16px rgba(8,132,88,.1)}
        .mobile-attendance-ring svg{width:42px;height:42px;fill:none;stroke:#078858;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .mobile-attendance-clock{color:#193d31;font-size:29px;font-weight:800;letter-spacing:.2px;font-variant-numeric:tabular-nums}
        .mobile-attendance-date{margin-top:3px;color:#73867c;font-size:11px}
        .mobile-location-chip{display:inline-flex;align-items:center;gap:6px;margin-top:10px;padding:7px 10px;border-radius:999px;background:#e9f8f0;color:#3b755d;font-size:10px;font-weight:700}
        .mobile-location-chip svg{width:13px;height:13px;fill:none;stroke:#09855c;stroke-width:2}
        .mobile-visually-hidden{position:fixed!important;top:-1000px!important;left:-1000px!important;width:1px!important;height:1px!important;overflow:hidden!important;opacity:0!important}
        .mobile-photo-preview{display:flex;align-items:center;gap:10px;margin:10px 0;padding:8px;border:1px solid #dcefe4;border-radius:12px;background:#f4fbf7}
        .mobile-photo-preview[hidden]{display:none}
        .mobile-photo-preview img{width:48px;height:48px;border-radius:9px;object-fit:cover}
        .mobile-photo-preview span{color:#287453;font-size:11px;font-weight:700}
        .mobile-camera-modal[hidden]{display:none}
        .mobile-camera-modal{position:fixed;inset:0;z-index:30;display:grid;place-items:center;padding:18px}
        .mobile-camera-backdrop{position:absolute;inset:0;padding:0;border:0;background:rgba(8,32,23,.72);backdrop-filter:blur(5px)}
        .mobile-camera-panel{position:relative;z-index:1;width:min(100%,430px);padding:16px;border:1px solid rgba(255,255,255,.5);border-radius:22px;background:#fff;box-shadow:0 24px 70px rgba(0,0,0,.24)}
        .mobile-camera-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:11px}
        .mobile-camera-head h2{margin:0;color:#173b2f;font-size:16px}
        .mobile-camera-head p{margin:4px 0 0;color:#788980;font-size:11px;line-height:1.45}
        .mobile-camera-feed,.mobile-camera-preview{display:block;width:100%;max-height:min(58vh,520px);aspect-ratio:3/4;border-radius:15px;background:#0d2019;object-fit:cover}
        .mobile-camera-preview[hidden],.mobile-camera-feed[hidden]{display:none}
        .mobile-camera-error{margin:10px 0;padding:10px;border-radius:10px;background:#fff4e5;color:#805414;font-size:11px;line-height:1.5}
        .mobile-camera-error[hidden]{display:none}
        .mobile-camera-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}
        .mobile-camera-actions .mobile-button-block{grid-column:1/-1}
        .mobile-camera-actions [hidden]{display:none}
        @media(max-width:370px){.mobile-shortcut-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.mobile-shortcut{min-height:70px;flex-direction:row;justify-content:flex-start;padding:10px}.mobile-hero-attendance{align-items:flex-start}.mobile-hero-status{padding-top:2px}}
        @media(min-width:700px){.mobile-dashboard-hero{margin-top:-18px}}
        @media print{.mobile-camera-modal{display:none!important}}
    </style>
</head>
<body>
    <div class="mobile-shell">
        <header class="mobile-topbar">
            <div class="mobile-brand">
                <img src="{{ asset('logo-garden.png') }}" alt="">
                <span><strong>Garden Mobile</strong><small>{{ $employee->name }} · {{ $employee->user?->companyUnit?->name ?? 'Unit' }}</small></span>
            </div>
            <div class="mobile-topbar-actions">
                <button class="mobile-pwa-install" type="button" data-pwa-install aria-label="Install aplikasi Garden Mobile">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4"></path><path d="M5 15v5h14v-5"></path></svg>
                    <span>Install</span>
                </button>
                <form method="POST" action="{{ route('mobile.logout') }}">
                    @csrf
                    <button class="mobile-logout" type="submit">Keluar</button>
                </form>
            </div>
        </header>
        <div class="mobile-install-help" data-pwa-install-help role="status" hidden>
            Untuk menginstal, buka menu browser lalu pilih <strong>Tambahkan ke layar utama</strong> atau <strong>Install aplikasi</strong>.
        </div>

        <main class="mobile-content">
            @if (session('success'))
                <div class="mobile-alert mobile-alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mobile-alert mobile-alert-error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="mobile-alert mobile-alert-error" role="alert">
                    <ul style="margin:0;padding-left:18px">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>

        <div class="mobile-camera-modal" data-camera-dialog hidden>
            <button type="button" class="mobile-camera-backdrop" data-camera-cancel aria-label="Tutup kamera"></button>
            <section class="mobile-camera-panel" role="dialog" aria-modal="true" aria-labelledby="cameraDialogTitle">
                <div class="mobile-camera-head">
                    <div><h2 id="cameraDialogTitle">Foto presensi</h2><p>Posisikan wajah di tengah bingkai, lalu ambil foto untuk mengirim presensi.</p></div>
                </div>
                <video class="mobile-camera-feed" data-camera-video autoplay playsinline muted></video>
                <img class="mobile-camera-preview" data-camera-preview alt="Pratinjau foto presensi" hidden>
                <canvas data-camera-canvas hidden></canvas>
                <div class="mobile-camera-error" data-camera-error role="alert" hidden></div>
                <div class="mobile-camera-actions">
                    <button class="mobile-button mobile-button-block" type="button" data-camera-capture hidden>Ambil foto</button>
                    <button class="mobile-button mobile-button-block" type="button" data-camera-use hidden>Gunakan foto &amp; simpan presensi</button>
                    <button class="mobile-button mobile-button-secondary" type="button" data-camera-retake hidden>Ambil ulang</button>
                    <button class="mobile-button mobile-button-secondary" type="button" data-camera-fallback hidden>Buka kamera perangkat</button>
                    <button class="mobile-button mobile-button-secondary mobile-button-block" type="button" data-camera-cancel>Batalkan</button>
                </div>
            </section>
        </div>

        <nav class="mobile-nav" aria-label="Navigasi Garden Mobile">
            <a href="{{ route('mobile.dashboard') }}" class="{{ request()->routeIs('mobile.dashboard') ? 'is-active' : '' }}" aria-label="Beranda">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg><span>Beranda</span>
            </a>
            <a href="{{ route('mobile.attendance') }}" class="{{ request()->routeIs('mobile.attendance*') ? 'is-active' : '' }}" aria-label="Presensi">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg><span>Presensi</span>
            </a>
            <a href="{{ route('mobile.leave-requests') }}" class="{{ request()->routeIs('mobile.leave-requests*') ? 'is-active' : '' }}" aria-label="Pengajuan izin">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"></rect><path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7"></path></svg><span>Izin</span>
            </a>
            <a href="{{ route('mobile.preorders') }}" class="{{ request()->routeIs('mobile.preorders') ? 'is-active' : '' }}" aria-label="Pre-order">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16l-1 13H5L4 7Z"></path><path d="M9 9V6a3 3 0 0 1 6 0v3"></path></svg><span>Pre-order</span>
            </a>
            <a href="{{ route('mobile.payroll') }}" class="{{ request()->routeIs('mobile.payroll*') ? 'is-active' : '' }}" aria-label="Slip gaji">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"></path><path d="M9 8h6M9 12h6M9 16h3"></path></svg><span>Slip gaji</span>
            </a>
        </nav>
    </div>

    <script>
        (function () {
            const installButton = document.querySelector('[data-pwa-install]');
            const installHelp = document.querySelector('[data-pwa-install-help]');
            let deferredInstallPrompt = null;

            function isInstalled() {
                return window.matchMedia('(display-mode: standalone)').matches
                    || navigator.standalone === true;
            }

            function hideInstallButton() {
                installButton.hidden = true;
                installHelp.hidden = true;
                deferredInstallPrompt = null;
            }

            if (isInstalled()) {
                hideInstallButton();
            } else {
                installButton.hidden = false;
            }

            window.addEventListener('beforeinstallprompt', function (event) {
                if (isInstalled()) {
                    hideInstallButton();
                    return;
                }

                event.preventDefault();
                deferredInstallPrompt = event;
                installButton.hidden = false;
                installHelp.hidden = true;
            });

            installButton.addEventListener('click', async function () {
                if (!deferredInstallPrompt) {
                    installHelp.hidden = false;
                    return;
                }

                const installPrompt = deferredInstallPrompt;
                deferredInstallPrompt = null;

                try {
                    await installPrompt.prompt();
                    const choice = await installPrompt.userChoice;
                    if (choice.outcome === 'accepted') {
                        hideInstallButton();
                    } else {
                        installHelp.hidden = false;
                    }
                } catch (error) {
                    console.error('Prompt instalasi Garden Mobile gagal.', error);
                    installHelp.hidden = false;
                }
            });

            window.addEventListener('appinstalled', hideInstallButton);

            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker
                        .register(@json(request()->getBaseUrl().'/employee-mobile-sw.js', JSON_UNESCAPED_SLASHES), { scope: @json(request()->getBaseUrl().'/mobile/', JSON_UNESCAPED_SLASHES) })
                        .catch((error) => console.error('Service worker Garden Mobile gagal didaftarkan.', error));
                });
            }
        }());
    </script>

    <script>
        (function () {
            const cameraDialog = document.querySelector('[data-camera-dialog]');
            const cameraVideo = cameraDialog.querySelector('[data-camera-video]');
            const cameraPreview = cameraDialog.querySelector('[data-camera-preview]');
            const cameraCanvas = cameraDialog.querySelector('[data-camera-canvas]');
            const cameraError = cameraDialog.querySelector('[data-camera-error]');
            const captureButton = cameraDialog.querySelector('[data-camera-capture]');
            const useButton = cameraDialog.querySelector('[data-camera-use]');
            const retakeButton = cameraDialog.querySelector('[data-camera-retake]');
            const fallbackButton = cameraDialog.querySelector('[data-camera-fallback]');
            let cameraStream = null;
            let activeForm = null;
            let previewUrl = null;

            function stopCamera() {
                if (cameraStream) {
                    cameraStream.getTracks().forEach((track) => track.stop());
                    cameraStream = null;
                }
                cameraVideo.srcObject = null;
            }

            function closeCamera() {
                stopCamera();
                cameraDialog.hidden = true;
                activeForm = null;
            }

            function showCameraError(message) {
                cameraError.textContent = message;
                cameraError.hidden = false;
                fallbackButton.hidden = false;
            }

            function resetCameraDialog() {
                cameraError.hidden = true;
                cameraError.textContent = '';
                cameraPreview.hidden = true;
                cameraVideo.hidden = false;
                captureButton.hidden = true;
                useButton.hidden = true;
                retakeButton.hidden = true;
                fallbackButton.hidden = true;
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }
            }

            function openCamera(form) {
                activeForm = form;
                resetCameraDialog();
                cameraDialog.hidden = false;
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    showCameraError('Kamera langsung tidak tersedia di browser ini. Gunakan kamera perangkat sebagai alternatif.');
                    return;
                }

                navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: {
                        facingMode: { ideal: 'user' },
                        width: { ideal: 1280 },
                        height: { ideal: 1600 }
                    }
                }).then((stream) => {
                    if (cameraDialog.hidden) {
                        stream.getTracks().forEach((track) => track.stop());
                        return null;
                    }
                    cameraStream = stream;
                    cameraVideo.srcObject = stream;
                    return cameraVideo.play();
                }).then(() => {
                    if (!cameraDialog.hidden) captureButton.hidden = false;
                }).catch((error) => {
                    stopCamera();
                    const message = error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError'
                        ? 'Izin kamera ditolak. Izinkan kamera untuk Garden Mobile, atau gunakan kamera perangkat.'
                        : 'Kamera tidak dapat dibuka. Pastikan izin kamera aktif, lalu coba lagi atau gunakan kamera perangkat.';
                    showCameraError(message);
                });
            }

            function setPhoto(form, blob) {
                const photoInput = form.querySelector('[data-camera-input]');
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], 'foto-presensi-' + Date.now() + '.jpg', { type: 'image/jpeg' }));
                photoInput.files = transfer.files;
                form.dataset.cameraReady = 'true';

                const photoPreview = form.querySelector('[data-photo-preview]');
                if (photoPreview) {
                    const image = photoPreview.querySelector('img');
                    if (previewUrl) URL.revokeObjectURL(previewUrl);
                    previewUrl = URL.createObjectURL(blob);
                    image.src = previewUrl;
                    photoPreview.hidden = false;
                }
            }

            function requestLocationAndSubmit(form) {
                const button = form.querySelector('button[type="submit"]');
                const status = form.querySelector('[data-location-status]');
                const latitude = form.querySelector('[name="latitude"]');
                const longitude = form.querySelector('[name="longitude"]');
                if (!navigator.geolocation) {
                    status.textContent = 'Browser ini tidak mendukung akses lokasi.';
                    return;
                }

                button.disabled = true;
                status.textContent = 'Mengambil lokasi GPS... Izinkan akses lokasi pada browser.';
                navigator.geolocation.getCurrentPosition((position) => {
                    latitude.value = position.coords.latitude;
                    longitude.value = position.coords.longitude;
                    form.dataset.locationReady = 'true';
                    status.textContent = 'Foto dan lokasi didapatkan. Presensi sedang dikirim.';
                    form.requestSubmit();
                }, (error) => {
                    button.disabled = false;
                    status.textContent = error.code === error.PERMISSION_DENIED
                        ? 'Akses lokasi ditolak. Aktifkan izin lokasi untuk Garden Mobile lalu tekan simpan kembali.'
                        : 'Lokasi tidak berhasil diambil. Pastikan GPS aktif lalu tekan simpan kembali.';
                }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
            }

            document.querySelectorAll('[data-attendance-form]').forEach((form) => {
                const photoInput = form.querySelector('[data-camera-input]');
                form.addEventListener('submit', (event) => {
                    if (form.dataset.cameraReady !== 'true') {
                        event.preventDefault();
                        openCamera(form);
                        return;
                    }
                    if (form.dataset.locationReady !== 'true') {
                        event.preventDefault();
                        requestLocationAndSubmit(form);
                    }
                });

                photoInput.addEventListener('change', () => {
                    if (!photoInput.files || !photoInput.files.length) return;
                    form.dataset.cameraReady = 'true';
                    closeCamera();
                    requestLocationAndSubmit(form);
                });
            });

            captureButton.addEventListener('click', () => {
                if (!activeForm || !cameraVideo.videoWidth) return;
                const form = activeForm;
                const scale = Math.min(1, 1600 / cameraVideo.videoWidth, 1600 / cameraVideo.videoHeight);
                cameraCanvas.width = Math.round(cameraVideo.videoWidth * scale);
                cameraCanvas.height = Math.round(cameraVideo.videoHeight * scale);
                cameraCanvas.getContext('2d').drawImage(cameraVideo, 0, 0, cameraCanvas.width, cameraCanvas.height);
                cameraCanvas.toBlob((blob) => {
                    if (!blob) {
                        showCameraError('Foto tidak berhasil diproses. Silakan ambil ulang.');
                        return;
                    }
                    try {
                        setPhoto(form, blob);
                    } catch (error) {
                        showCameraError('Foto tidak dapat digunakan pada browser ini. Coba kamera perangkat.');
                        return;
                    }
                    stopCamera();
                    cameraVideo.hidden = true;
                    cameraPreview.src = previewUrl;
                    cameraPreview.hidden = false;
                    captureButton.hidden = true;
                    useButton.hidden = false;
                    retakeButton.hidden = false;
                    cameraError.hidden = true;
                }, 'image/jpeg', 0.88);
            });

            useButton.addEventListener('click', () => {
                const form = activeForm;
                closeCamera();
                if (form) requestLocationAndSubmit(form);
            });

            retakeButton.addEventListener('click', () => {
                if (activeForm) openCamera(activeForm);
            });

            fallbackButton.addEventListener('click', () => {
                const form = activeForm;
                if (!form) return;
                closeCamera();
                activeForm = form;
                form.querySelector('[data-camera-input]').click();
            });

            cameraDialog.querySelectorAll('[data-camera-cancel]').forEach((button) => {
                button.addEventListener('click', closeCamera);
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !cameraDialog.hidden) closeCamera();
            });

            document.querySelectorAll('[data-mobile-clock]').forEach((clock) => {
                const date = clock.parentElement.querySelector('[data-mobile-date]');
                const updateClock = () => {
                    const now = new Date();
                    clock.textContent = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false
                    }).format(now);
                    if (date) {
                        date.textContent = new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Jakarta',
                            weekday: 'long',
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric'
                        }).format(now);
                    }
                };
                updateClock();
                window.setInterval(updateClock, 30000);
            });

            window.addEventListener('pagehide', stopCamera);
        }());
    </script>
    @stack('scripts')
</body>
</html>
