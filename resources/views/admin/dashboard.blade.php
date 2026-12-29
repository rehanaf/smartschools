@extends('admin.layout')

@section('title', 'Dashboard')
@section('subtitle', now()->locale('id')->translatedFormat('l, j F Y'))

@php
    $cards = [
        ['Siswa', $stats['students'], 'Terdaftar', 'admin.students.index', 'student', 'indigo'],
        ['Kelas', $stats['classes'], 'Rombel aktif', 'admin.classes.index', 'buildings', 'emerald'],
        ['Pegawai', $stats['employees'], 'Guru & tendik', 'admin.employees.index', 'identification-card', 'orange'],
    ];

    $menus = [
        ['Kehadiran Siswa', 'admin.academic.attendance.students', 'calendar-check', 'emerald'],
        ['Izin & Sakit', 'admin.permissions.student.index', 'clipboard-text', 'sky'],
        ['Pembayaran', 'admin.payments.index', 'credit-card', 'teal'],
        ['Pelanggaran', 'admin.violations.index', 'warning-circle', 'orange'],
        ['Kehadiran Pegawai', 'admin.academic.attendance.teachers', 'identification-card', 'indigo'],
        ['E-Raport', 'admin.reports.index', 'exam', 'rose'],
        ['Akademik', 'admin.academic.index', 'chart-bar', 'indigo'],
        ['Profil Sekolah', 'admin.profile.edit', 'gear-six', 'sky'],
    ];

    $checks = [
        'Siswa tanpa NISN' => $quality['no_nisn'],
        'Siswa belum masuk kelas' => $quality['no_class'],
        'Siswa tanpa nomor telepon' => $quality['no_phone'],
    ];
@endphp

@section('content')
    <section class="stat-grid three">
        @foreach ($cards as [$label, $total, $note, $route, $icon, $tone])
            <a class="stat" href="{{ route($route) }}">
                <div class="stat-head">
                    <span class="stat-label">{{ $label }}</span>
                    <div class="stat-icon tone-{{ $tone }}"><x-portal.icon :name="$icon" weight="fill" /></div>
                </div>
                <strong class="stat-value">{{ number_format($total, 0, ',', '.') }}</strong>
                <span class="stat-foot">{{ $note }}</span>
            </a>
        @endforeach
    </section>

    <div class="split-grid">
        <section class="card">
            <div class="card-head">
                <h2>Menu Cepat</h2>
            </div>
            <nav class="quick-grid" aria-label="Menu cepat">
                @foreach ($menus as [$label, $route, $icon, $tone])
                    <a class="quick-link" href="{{ route($route) }}">
                        <span class="stat-icon tone-{{ $tone }}"><x-portal.icon :name="$icon" weight="fill" /></span>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Kelengkapan Data Siswa</h2>
            </div>
            <ul class="quality-list">
                @foreach ($checks as $label => $total)
                    <li>
                        <span>{{ $label }}</span>
                        <span class="badge {{ $total > 0 ? 'warn' : 'ok' }}">{{ number_format($total, 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
