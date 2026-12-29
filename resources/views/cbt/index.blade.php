<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($faviconUrl = \App\Models\SchoolProfile::faviconUrl())
    @if ($faviconUrl)<link rel="icon" href="{{ $faviconUrl }}">@endif

    <title>CBT / Ujian Online — {{ config('apps.school.name', 'SMAN 7 Cirebon') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin.css') }}">
</head>
<body>
<div class="admin" style="padding: 2rem; max-width: 900px; margin: 0 auto;">
    <header style="margin-bottom: 2rem;">
        <h1>CBT / Ujian Online (Moodle Hub)</h1>
        <p class="muted">Platform ujian online, materi pembelajaran, dan kuis latihan mandiri.</p>
        <div style="margin-top: 1rem;">
            <a href="{{ route('home') }}" class="btn ghost sm">&larr; Beranda Utama</a>
            <a href="{{ route('portal.login') }}" class="btn primary sm">Login Portal Siswa</a>
        </div>
    </header>

    @forelse ($courses as $course)
        <section class="card" style="margin-bottom: 1.5rem;">
            <div class="card-head">
                <h2>{{ $course->name }}</h2>
                <span class="badge ok">{{ $course->category ?: 'Mata Pelajaran' }}</span>
            </div>
            <div style="padding: 1.25rem;">
                <p><strong>Mata Pelajaran:</strong> {{ $course->subject->name ?? 'Umum' }}</p>
                <h3 style="margin-top: 1rem; font-size: 1rem;">Daftar Kuis &amp; Latihan (Unlimited Attempts):</h3>
                <ul style="margin-top: 0.5rem; padding-left: 1.5rem;">
                    @forelse ($course->quizzes as $quiz)
                        <li style="margin-bottom: 0.5rem;">
                            <a href="{{ route('cbt.quiz', $quiz) }}" style="color: #2563eb; font-weight: 600; text-decoration: underline;">
                                {{ $quiz->name }}
                            </a>
                            <span class="badge gray sm" style="margin-left: 0.5rem;">Durasi: {{ $quiz->time_limit_minutes ?? 30 }} menit</span>
                        </li>
                    @empty
                        <li class="muted">Belum ada kuis pada mata pelajaran ini.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    @empty
        <div class="card" style="padding: 2rem; text-align: center;">
            <p class="muted">Belum ada kursus atau materi CBT yang tersedia.</p>
        </div>
    @endforelse
</div>
</body>
</html>
