<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') — Panel Admin {{ $schoolName ?? 'SMAN 7 Cirebon' }}</title>
    @php($faviconUrl = \App\Models\SchoolProfile::faviconUrl())
    @if ($faviconUrl)<link rel="icon" href="{{ $faviconUrl }}">@endif

    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}?v={{ @filemtime(public_path('assets/fonts.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('assets/admin.css') }}?v={{ @filemtime(public_path('assets/admin.css')) ?: time() }}">
</head>
<body>
<svg class="svg-defs" aria-hidden="true" style="display:none">
    <symbol id="i-dash" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
    <symbol id="i-students" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3.2"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 4.2a3.2 3.2 0 0 1 0 5.6"/></symbol>
    <symbol id="i-class" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/><path d="m3 17.5 9 5 9-5"/></symbol>
    <symbol id="i-employee" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/></symbol>
    <symbol id="i-source" viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/></symbol>
    <symbol id="i-sync" viewBox="0 0 24 24"><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M3 21v-5h5"/><path d="M21 3v5h-5"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a7 7 0 0 1 7-7h2a7 7 0 0 1 7 7v1"/></symbol>
    <symbol id="i-external" viewBox="0 0 24 24"><path d="M14 3h7v7"/><path d="M21 3 11 13"/><path d="M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></symbol>
    <symbol id="i-academic" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 9h18"/><path d="m9 15 2 2 4-4"/></symbol>
    <symbol id="i-book" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></symbol>
    <symbol id="i-report" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8M8 9h2"/></symbol>
    <symbol id="i-school" viewBox="0 0 24 24"><path d="m3 9 9-6 9 6"/><path d="M5 9v11h14V9"/><path d="M9 20v-6h6v6"/><path d="M12 3v3"/></symbol>
    <symbol id="i-pin" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.8"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 9h18"/><path d="M8 13h2M14 13h2M8 17h2M14 17h2"/></symbol>
    <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
</svg>

<div class="admin">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('admin.dashboard') }}">
            <span class="brand-mark">
                @if ($faviconUrl)
                    <img src="{{ $faviconUrl }}" alt="Logo {{ $schoolName ?? 'Sekolah' }}">
                @else
                    SS
                @endif
            </span>
            <span class="brand-text">
                <strong>{{ $schoolName ?? 'SMAN 7 Cirebon' }}</strong>
                <small>Panel Admin</small>
            </span>
        </a>

        <nav class="nav">
            <span class="nav-label">Ringkasan</span>
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <svg class="ico"><use href="#i-dash"/></svg> Dashboard
            </a>
            <a class="nav-link {{ request()->routeIs('admin.academic.index') ? 'active' : '' }}" href="{{ route('admin.academic.index') }}">
                <svg class="ico"><use href="#i-academic"/></svg> Akademik
            </a>
            @php($attendanceActive = request()->routeIs('admin.academic.attendance*'))
            <div class="nav-group" data-nav-group="attendance" data-active="{{ $attendanceActive ? '1' : '0' }}">
                <button type="button" class="nav-group-toggle" data-nav-toggle aria-expanded="{{ $attendanceActive ? 'true' : 'false' }}">
                    <span class="nav-group-label">
                        <svg class="ico"><use href="#i-clock"/></svg> Kehadiran
                    </span>
                    <svg class="ico nav-chevron"><use href="#i-chevron"/></svg>
                </button>
                <div class="nav-sub">
                    <a class="nav-link {{ request()->routeIs('admin.academic.attendance.students') ? 'active' : '' }}" href="{{ route('admin.academic.attendance.students') }}">
                        <svg class="ico"><use href="#i-students"/></svg> Kehadiran Siswa
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.academic.attendance.teachers') ? 'active' : '' }}" href="{{ route('admin.academic.attendance.teachers') }}">
                        <svg class="ico"><use href="#i-employee"/></svg> Kehadiran Pegawai
                    </a>
                </div>
            </div>

            <span class="nav-label">Akademik</span>
            <a class="nav-link {{ request()->routeIs('admin.subjects.*') ? 'active' : '' }}" href="{{ route('admin.subjects.index') }}">
                <svg class="ico"><use href="#i-book"/></svg> Mata Pelajaran
            </a>
            <a class="nav-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}" href="{{ route('admin.schedules.index') }}">
                <svg class="ico"><use href="#i-class"/></svg> Jadwal Mengajar
            </a>
            <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">
                <svg class="ico"><use href="#i-report"/></svg> E-Raport
            </a>

            @php($masterDataActive = request()->routeIs(
                'admin.students.*',
                'admin.classes.*',
                'admin.employees.*',
                'admin.profile.*',
                'admin.payments.*',
                'admin.violations.*',
                'admin.permissions.*'
            ))
            <div class="nav-group" data-nav-group="master-data" data-active="{{ $masterDataActive ? '1' : '0' }}">
                <button type="button" class="nav-group-toggle" data-nav-toggle aria-expanded="true">
                    <span class="nav-group-label">
                        <svg class="ico"><use href="#i-source"/></svg> Master Data
                    </span>
                    <svg class="ico nav-chevron"><use href="#i-chevron"/></svg>
                </button>
                <div class="nav-sub">
                    <a class="nav-link {{ request()->routeIs('admin.students.*') ? 'active' : '' }}" href="{{ route('admin.students.index') }}">
                        <svg class="ico"><use href="#i-students"/></svg> Siswa
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.classes.*') ? 'active' : '' }}" href="{{ route('admin.classes.index') }}">
                        <svg class="ico"><use href="#i-class"/></svg> Kelas
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}" href="{{ route('admin.employees.index') }}">
                        <svg class="ico"><use href="#i-employee"/></svg> Pegawai
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.profile.locations.*') ? 'active' : '' }}" href="{{ route('admin.profile.locations.index') }}">
                        <svg class="ico"><use href="#i-pin"/></svg> Titik Lokasi
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.profile.hours.*') ? 'active' : '' }}" href="{{ route('admin.profile.hours.index') }}">
                        <svg class="ico"><use href="#i-clock"/></svg> Jam Sekolah
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.profile.holidays.*') ? 'active' : '' }}" href="{{ route('admin.profile.holidays.index') }}">
                        <svg class="ico"><use href="#i-calendar"/></svg> Hari Libur
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.profile.edit') ? 'active' : '' }}" href="{{ route('admin.profile.edit') }}">
                        <svg class="ico"><use href="#i-school"/></svg> Profil Sekolah
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">
                        <svg class="ico"><use href="#i-report"/></svg> Pembayaran
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.violations.*') ? 'active' : '' }}" href="{{ route('admin.violations.index') }}">
                        <svg class="ico"><use href="#i-report"/></svg> Pelanggaran & BK
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}" href="{{ route('admin.permissions.student.index') }}">
                        <svg class="ico"><use href="#i-report"/></svg> Izin & Sakit
                        @include('admin.permissions._pending-count', ['count' => \App\Models\StudentPermission::pending()->count() + \App\Models\EmployeePermission::pending()->count()])
                    </a>
                </div>
            </div>



            <span class="nav-label">Sistem</span>
            <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                <svg class="ico"><use href="#i-user"/></svg> Pengguna
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="who">
                <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                <span class="who-text">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->email }}</small>
                </span>
            </div>
            <div class="side-actions">
                <a class="btn ghost-light sm" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <svg class="ico"><use href="#i-external"/></svg> Beranda
                </a>
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn ghost-light sm" type="submit">
                        <svg class="ico"><use href="#i-logout"/></svg> Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="body">
        <header class="topbar">
            <button class="menu-btn" id="menuBtn" type="button" aria-label="Buka menu">
                <span></span><span></span><span></span>
            </button>
            <div class="titles">
                <h1>@yield('title', 'Dashboard')</h1>
                <p>@yield('subtitle')</p>
            </div>
            <div class="top-actions">@yield('actions')</div>
        </header>

        <main class="content">
            @if (session('status'))
                <div class="alert ok" role="status">{{ session('status') }}</div>
            @endif

            @if (session('error'))
                <div class="alert danger" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert danger" role="alert">
                    <strong>Periksa kembali isian berikut:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    (function () {
        var body = document.body;
        var open = function () { body.classList.add('nav-open'); };
        var close = function () { body.classList.remove('nav-open'); };

        document.getElementById('menuBtn')?.addEventListener('click', open);
        document.getElementById('overlay')?.addEventListener('click', close);

        var navGroup = document.querySelector('[data-nav-group="master-data"]');
        if (navGroup) {
            var navToggle = navGroup.querySelector('[data-nav-toggle]');
            var storageKey = 'smartschools.masterDataCollapsed';
            var collapsed = false;

            try {
                collapsed = localStorage.getItem(storageKey) === '1';
            } catch (e) {}

            if (navGroup.dataset.active === '1') {
                collapsed = false;
            }

            var apply = function (state) {
                navGroup.classList.toggle('is-collapsed', state);
                if (navToggle) navToggle.setAttribute('aria-expanded', state ? 'false' : 'true');
            };

            apply(collapsed);

            navToggle?.addEventListener('click', function () {
                var next = !navGroup.classList.contains('is-collapsed');
                apply(next);
                try {
                    localStorage.setItem(storageKey, next ? '1' : '0');
                } catch (e) {}
            });
        }

        var exportMenus = document.querySelectorAll('[data-export-menu]');
        var closeExportMenus = function (except) {
            exportMenus.forEach(function (menu) {
                if (menu === except) return;
                menu.classList.remove('is-open');
                menu.querySelector('[data-export-toggle]')?.setAttribute('aria-expanded', 'false');
            });
        };

        exportMenus.forEach(function (menu) {
            var toggle = menu.querySelector('[data-export-toggle]');
            toggle?.addEventListener('click', function (event) {
                event.stopPropagation();
                var willOpen = !menu.classList.contains('is-open');
                closeExportMenus(menu);
                menu.classList.toggle('is-open', willOpen);
                toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });

            menu.querySelectorAll('.export-option').forEach(function (link) {
                link.addEventListener('click', function () {
                    closeExportMenus();
                });
            });
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-export-menu]')) {
                closeExportMenus();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeExportMenus();
            }
        });
    })();
</script>
</body>
</html>
