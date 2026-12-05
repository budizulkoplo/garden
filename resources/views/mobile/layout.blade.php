<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#087f5b">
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
        @media print{body,.mobile-shell{width:100%;min-height:0;margin:0;padding:0;background:#fff;box-shadow:none;border:0}.mobile-topbar,.mobile-nav,.mobile-print-actions{display:none!important}.mobile-content{padding:0}.mobile-card{box-shadow:none}}
    </style>
</head>
<body>
    <div class="mobile-shell">
        <header class="mobile-topbar">
            <div class="mobile-brand">
                <img src="{{ asset('logo-garden.png') }}" alt="">
                <span><strong>Garden Mobile</strong><small>{{ $employee->name }} · {{ $employee->user?->companyUnit?->name ?? 'Unit' }}</small></span>
            </div>
            <form method="POST" action="{{ route('mobile.logout') }}">
                @csrf
                <button class="mobile-logout" type="submit">Keluar</button>
            </form>
        </header>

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

        <nav class="mobile-nav" aria-label="Navigasi Garden Mobile">
            <a href="{{ route('mobile.dashboard') }}" class="{{ request()->routeIs('mobile.dashboard') ? 'is-active' : '' }}"><span>BR</span><span>Beranda</span></a>
            <a href="{{ route('mobile.attendance') }}" class="{{ request()->routeIs('mobile.attendance*') ? 'is-active' : '' }}"><span>PS</span><span>Presensi</span></a>
            <a href="{{ route('mobile.leave-requests') }}" class="{{ request()->routeIs('mobile.leave-requests*') ? 'is-active' : '' }}"><span>IZ</span><span>Izin</span></a>
            <a href="{{ route('mobile.preorders') }}" class="{{ request()->routeIs('mobile.preorders') ? 'is-active' : '' }}"><span>PO</span><span>Pre-order</span></a>
            <a href="{{ route('mobile.payroll') }}" class="{{ request()->routeIs('mobile.payroll*') ? 'is-active' : '' }}"><span>SL</span><span>Slip gaji</span></a>
        </nav>
    </div>

    <script>
        document.querySelectorAll('[data-location-form]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.locationReady === 'true') return;
                event.preventDefault();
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
                    status.textContent = 'Lokasi didapatkan. Presensi sedang dikirim.';
                    form.requestSubmit();
                }, (error) => {
                    button.disabled = false;
                    status.textContent = error.code === error.PERMISSION_DENIED
                        ? 'Akses lokasi ditolak. Aktifkan izin lokasi untuk Garden Mobile.'
                        : 'Lokasi tidak berhasil diambil. Pastikan GPS aktif lalu coba lagi.';
                }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
