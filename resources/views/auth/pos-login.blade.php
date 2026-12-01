<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('garden-ico.png') }}">
    <title>Masuk | Garden System</title>
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: 24px;
            color: #17352b;
            background:
                radial-gradient(circle at 85% 15%, rgba(16, 185, 129, .23), transparent 28%),
                linear-gradient(145deg, #022c22, #047857 62%, #10b981);
            font-family: "Open Sans", Arial, sans-serif;
        }
        .login-card {
            width: min(100%, 430px);
            padding: 38px;
            border: 1px solid rgba(255, 255, 255, .7);
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 25px 70px rgba(0, 30, 22, .25);
        }
        .brand-mark { margin-right: auto; margin-left: auto; }
        .brand-mark {
            display: grid;
            place-items: center;
            width: 68px;
            height: 68px;
            margin-bottom: 22px;
            border-radius: 16px;
            object-fit: contain;
        }
        h1 { margin: 0 0 8px; font-size: 25px; font-weight: 800; color: #064e3b; }
        .subtitle { margin: 0 0 26px; color: #71847b; }
        .form-group { margin-bottom: 18px; }
        .form-control {
            height: 46px;
            border-color: #dce8e2;
            border-radius: 10px;
            box-shadow: none;
        }
        .form-control:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, .12);
        }
        .btn-login {
            width: 100%;
            height: 48px;
            margin-top: 6px;
            border: 0;
            border-radius: 10px;
            color: #fff;
            background: #059669;
            font-weight: 700;
        }
        .btn-login:hover, .btn-login:focus { color: #fff; background: #047857; }
        .alert { border: 0; border-radius: 10px; }
        .login-footer { margin-top: 24px; color: #87968f; text-align: center; font-size: 12px; }
        .initial-loading {
            position: fixed;
            inset: 0;
            z-index: 10;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #fff;
            background: linear-gradient(145deg, #022c22, #047857 62%, #10b981);
            font-weight: 700;
        }
        .initial-loading img { width: 120px; height: 120px; object-fit: contain; }
        body.is-loaded .initial-loading { display: none; }
        @media (max-width: 480px) { .login-card { padding: 28px 22px; } }
    </style>
</head>
<body>
    <div class="initial-loading" role="status" aria-live="polite">
        <img src="{{ asset('garden-anim.gif') }}" alt="">
        <span>Memuat Garden System...</span>
    </div>
    <main class="login-card">
        <img class="brand-mark" src="{{ asset('garden-ico.png') }}" alt="Garden System">
        <h1>Garden System</h1>
        <p class="subtitle">Masuk untuk mengelola unit toko Anda.</p>

        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('authenticate') }}">
            @csrf
            <div class="form-group">
                <label for="username">Username</label>
                <input id="username" class="form-control" type="text" name="username"
                       value="{{ old('username') }}" autocomplete="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" class="form-control" type="password" name="password"
                       autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-login">Masuk <i class="fa fa-arrow-right"></i></button>
        </form>

        <div class="login-footer">Jungle Ecosystem &amp; Daisy Group</div>
    </main>
    <script>
        const gardenLoadingStartedAt = performance.now();
        window.addEventListener('load', function () {
            const gifCycleDuration = 3000;
            const remainingLoadingTime = Math.max(0, gifCycleDuration - (performance.now() - gardenLoadingStartedAt));
            window.setTimeout(function () {
                document.body.classList.add('is-loaded');
            }, remainingLoadingTime);
        });
    </script>
</body>
</html>
