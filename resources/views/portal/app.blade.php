<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Portal') — {{ $schoolName ?? 'SMAN 7 Cirebon' }}</title>
    @php($faviconUrl = \App\Models\SchoolProfile::faviconUrl())
    @if ($faviconUrl)<link rel="icon" href="{{ $faviconUrl }}">@endif
    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}?v={{ @filemtime(public_path('assets/fonts.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('assets/portal-app.css') }}?v={{ @filemtime(public_path('assets/portal-app.css')) ?: time() }}">
    @yield('head')
</head>
<body class="bg-slate-50 min-h-screen font-sans text-slate-800 antialiased">
    @if (session('status') || session('error'))
        <div id="toast" role="{{ session('error') ? 'alert' : 'status' }}" class="fixed top-6 left-1/2 -translate-x-1/2 z-[1000] w-max max-w-[calc(100vw-2rem)] bg-slate-800 text-white px-5 py-3 rounded-2xl shadow-xl text-sm font-medium flex items-center gap-2 transition-opacity duration-300">
            @if (session('error'))
                <x-portal.icon name="x-circle" weight="fill" class="text-rose-400 text-lg" />
            @else
                <x-portal.icon name="check-circle" weight="fill" class="text-emerald-400 text-lg" />
            @endif
            <span>{{ session('error') ?: session('status') }}</span>
        </div>
        <script>
            setTimeout(function () {
                const toast = document.getElementById('toast');
                toast.classList.add('opacity-0', 'pointer-events-none');
            }, {{ session('error') ? 8000 : 4000 }});
        </script>
    @endif

    @yield('body')
</body>
</html>
