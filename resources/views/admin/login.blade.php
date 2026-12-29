<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk Admin — {{ $schoolName ?? 'SMAN 7 Cirebon' }}</title>
    @php($faviconUrl = \App\Models\SchoolProfile::faviconUrl())
    @if ($faviconUrl)<link rel="icon" href="{{ $faviconUrl }}">@endif

    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}?v={{ @filemtime(public_path('assets/fonts.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('assets/admin.css') }}?v={{ @filemtime(public_path('assets/admin.css')) ?: time() }}">
</head>
<body class="login-body">
@php($dedicated = $dedicated ?? false)
<main class="login-shell">
    <section class="login-aside">
        <a class="brand light" href="{{ route('home') }}">
            <span class="brand-mark">
                @if ($faviconUrl)
                    <img src="{{ $faviconUrl }}" alt="Logo {{ $schoolName ?? 'Sekolah' }}">
                @else
                    SS
                @endif
            </span>
            <span class="brand-text">
                <strong>{{ $schoolName ?? 'SMAN 7 Cirebon' }}</strong>
                <small>Smart Schools</small>
            </span>
        </a>

        <div class="login-copy">
            <p class="eyebrow">Panel Admin</p>
            <h1>Kelola data sekolah dalam satu tempat.</h1>
            <p>Pantau data siswa, kelas, pegawai, sumber integrasi, dan riwayat sinkronisasi data.</p>
        </div>

        <ul class="login-points">
            <li>Master data manajemen akademik dan sekolah</li>
            <li>Audit log setiap proses sinkronisasi data</li>
            <li>Portal siswa &amp; wali menggunakan akun terdaftar</li>
        </ul>

        <p class="login-foot">&copy; {{ now()->year }} {{ $schoolName ?? 'SMAN 7 Cirebon' }}</p>
    </section>

    <section class="login-card">
        <h2>Masuk Admin</h2>
        <p class="muted">Gunakan akun operator yang terdaftar di panel ini.</p>

        @if ($errors->any())
            <div class="alert danger" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="post" action="{{ $dedicated ? route('login.admin.attempt') : route('admin.login.attempt') }}" class="form">
            @csrf

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   autocomplete="username" required autofocus>

            <label for="password">Password</label>
            <input id="password" name="password" type="password"
                   autocomplete="current-password" required>

            <label class="check">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="btn primary block">Masuk</button>
        </form>

        @if ($dedicated)
            <p class="hint">Khusus aplikasi Smart Schools Admin.</p>
        @else
            <p class="hint">
                <a href="{{ route('home') }}">← Kembali ke beranda</a>
                <span>&middot;</span>
                <a href="{{ route('portal.login') }}">Portal siswa / wali</a>
            </p>
        @endif
    </section>
</main>
</body>
</html>
