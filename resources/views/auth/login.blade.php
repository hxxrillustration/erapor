<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · E-Rapor Sekolah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            background: radial-gradient(circle at 15% 20%, #4338ca 0%, transparent 45%),
                        radial-gradient(circle at 85% 80%, #0891b2 0%, transparent 40%),
                        #14122e;
            font-family: "Segoe UI", system-ui, sans-serif;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 920px;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, .35);
            background: #fff;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }
        .login-visual {
            background: linear-gradient(160deg, #4338ca, #1e1b4b);
            color: #e0e7ff;
            padding: 44px 38px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .login-visual h2 { font-size: 26px; font-weight: 700; color: #fff; margin-bottom: 10px; }
        .login-visual p { font-size: 13.5px; line-height: 1.7; color: #c7d2fe; }
        .login-logo {
            width: 54px; height: 54px; border-radius: 16px;
            background: linear-gradient(135deg, #6366f1, #22d3ee);
            display: grid; place-items: center; font-size: 26px; color: #fff; margin-bottom: 22px;
        }
        .login-form { padding: 44px 38px; }
        .form-control { border-radius: 11px; padding: 11px 14px; }
        .btn-login { border-radius: 11px; padding: 11px; font-weight: 600; background: #4338ca; border: 0; }
        .btn-login:hover { background: #312e81; }
        .demo-account { font-size: 12px; color: #6b7280; }
        @media (max-width: 767.98px) { .login-card { grid-template-columns: 1fr; } .login-visual { display: none; } }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-visual">
        <div>
            <div class="login-logo"><i class="bi bi-mortarboard-fill"></i></div>
            <h2>E-Rapor Sekolah</h2>
            <p>Aplikasi pengisian rapor online untuk wali kelas kelas 1 SD sampai kelas 9 SMP. Kelola nilai, sikap, ekstrakurikuler, kehadiran, dan cetak rapor resmi dalam satu tempat.</p>
        </div>
        <div class="mt-4">
            <div class="d-flex gap-3" style="font-size:12.5px;color:#a5b4fc">
                <span><i class="bi bi-check-circle me-1"></i> Cetak PDF &amp; Word</span>
                <span><i class="bi bi-check-circle me-1"></i> Peringkat otomatis</span>
            </div>
        </div>
    </div>

    <div class="login-form">
        <h3 class="fw-bold mb-1" style="font-size:22px">Selamat datang</h3>
        <p class="text-muted mb-4" style="font-size:13.5px">Masuk dengan akun yang diberikan admin sekolah.</p>

        @if ($errors->any())
            <div class="alert alert-danger py-2" style="font-size:13px">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="username">Username</label>
                <input class="form-control" id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">Password</label>
                <input class="form-control" id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember" style="font-size:13px">Ingat saya</label>
            </div>
            <button class="btn btn-login btn-primary w-100 text-white" type="submit">
                Masuk <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </form>

        <hr class="my-4">
        <div class="demo-account">
            <div class="fw-semibold text-dark mb-1">Akun bawaan:</div>
            <div>Admin: <code>admin / admin123</code></div>
            <div>Kepala sekolah: <code>kepsek / kepsek123</code></div>
            <div>Wali kelas: <code>liviana / guru1</code> … <code>azizah / smp3</code></div>
        </div>
    </div>
</div>
</body>
</html>
