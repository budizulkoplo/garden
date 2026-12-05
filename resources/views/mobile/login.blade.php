<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#087f5b">
    <title>Masuk | Garden Mobile</title>
    <style>
        *{box-sizing:border-box}
        body{display:grid;min-height:100vh;place-items:center;margin:0;padding:18px;background:radial-gradient(circle at 85% 12%,#d7f3e5 0,transparent 28%),linear-gradient(160deg,#eaf7f0,#f6f8f6 55%,#fff);color:#1d352c;font-family:Arial,sans-serif}
        .mobile-login-card{width:min(100%,410px);overflow:hidden;border:1px solid #e4eee8;border-radius:23px;background:#fff;box-shadow:0 18px 50px rgba(10,65,45,.11)}
        .mobile-login-brand{position:relative;display:grid;justify-items:start;overflow:hidden;padding:28px 24px 23px;background:linear-gradient(135deg,#075f45,#07865f 68%,#12a878);color:#fff;text-align:left}
        .mobile-login-brand:after{position:absolute;top:-62px;right:-41px;width:175px;height:175px;border:1px solid rgba(255,255,255,.15);border-radius:50%;content:"";pointer-events:none}
        .mobile-login-brand img{position:relative;z-index:1;width:58px;height:58px;margin-bottom:16px;padding:5px;border:1px solid rgba(255,255,255,.42);border-radius:17px;background:#fff;object-fit:contain}
        .mobile-login-brand h1,.mobile-login-brand p{position:relative;z-index:1}
        .mobile-login-brand h1{margin:0;color:#fff;font-size:24px}
        .mobile-login-brand p{max-width:290px;margin:7px 0 0;color:#dcf7e9;font-size:12px;line-height:1.5}
        .mobile-login-alert{margin:14px 22px 0;padding:10px;border-radius:9px;background:#fff0f1;color:#a23c45;font-size:12px}
        .mobile-login-card form{margin:19px 22px 0}
        .mobile-login-group{margin-bottom:14px}
        .mobile-login-group label{display:block;margin-bottom:6px;font-size:12px;font-weight:700}
        .mobile-login-input{width:100%;height:46px;padding:10px 12px;border:1px solid #dce8e2;border-radius:10px;background:#fff;font-size:14px}
        .mobile-login-input:focus{outline:0;border-color:#087f5b;box-shadow:0 0 0 3px rgba(8,127,91,.1)}
        .mobile-login-submit{width:100%;height:47px;margin-top:5px;border:0;border-radius:11px;background:linear-gradient(115deg,#04966a,#08764f);color:#fff;font-weight:800;box-shadow:0 6px 14px rgba(4,125,83,.15)}
        .mobile-login-submit:active{transform:translateY(1px)}
        .mobile-login-links{display:grid;gap:9px;margin:19px 22px 22px;text-align:center;font-size:12px}
        .mobile-login-links a{color:#087f5b;text-decoration:none}
    </style>
</head>
<body>
    <main class="mobile-login-card">
        <div class="mobile-login-brand">
            <img src="{{ asset('logo-garden.png') }}" alt="Garden">
            <h1>Garden Mobile</h1>
            <p>Presensi, pengajuan izin, pre-order, dan slip gaji karyawan.</p>
        </div>

        @if (session('error'))
            <div class="mobile-login-alert" role="alert">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="mobile-login-alert" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mobile-login-alert" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('mobile.authenticate') }}">
            @csrf
            <div class="mobile-login-group">
                <label for="mobileUsername">Username</label>
                <input id="mobileUsername" class="mobile-login-input" type="text" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
            </div>
            <div class="mobile-login-group">
                <label for="mobilePassword">Password</label>
                <input id="mobilePassword" class="mobile-login-input" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="mobile-login-submit">Masuk Garden Mobile</button>
        </form>

        <div class="mobile-login-links">
            <a href="{{ route('login') }}">Login Garden System</a>
            <span style="color:#839189">Jungle Ecosystem &amp; Daisy Group</span>
        </div>
    </main>
</body>
</html>
