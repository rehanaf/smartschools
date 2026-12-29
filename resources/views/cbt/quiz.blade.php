<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($faviconUrl = \App\Models\SchoolProfile::faviconUrl())
    @if ($faviconUrl)<link rel="icon" href="{{ $faviconUrl }}">@endif

    <title>{{ $quiz->name }} — CBT</title>
    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin.css') }}">
</head>
<body>
<div class="admin" style="padding: 2rem; max-width: 800px; margin: 0 auto;">
    <header style="margin-bottom: 2rem;">
        <a href="{{ route('cbt.index') }}" class="btn ghost sm">&larr; Kembali ke Daftar CBT</a>
        <h1 style="margin-top: 0.5rem;">{{ $quiz->name }}</h1>
        <p class="muted">Mata Pelajaran: {{ $quiz->course->name }} &middot; Batas Waktu: {{ $quiz->time_limit_minutes ?? 30 }} Menit</p>
    </header>

    <section class="card">
        <div class="card-head">
            <h2>Petunjuk Pengerjaan (Unlimited Attempts)</h2>
            <span class="badge ok">Bebas Ulang</span>
        </div>
        <div style="padding: 1.5rem;">
            <p>Kuis ini diset dengan percobaan tanpa batas (<strong>Unlimited Attempts</strong>). Siswa dapat mengerjakan ulang kuis ini berkali-kali untuk meningkatkan pemahaman dan nilai latihan.</p>
            <div style="margin-top: 1.5rem; background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0;">
                <p style="font-weight: 600; margin-bottom: 0.5rem;">Contoh Pertanyaan Latihan:</p>
                <ol style="padding-left: 1.25rem;">
                    <li style="margin-bottom: 0.75rem;">Berapakah nilai x jika 2x + 4 = 10?
                        <div style="margin-top: 0.25rem;">
                            <label><input type="radio" name="q1"> A. 2</label><br>
                            <label><input type="radio" name="q1"> B. 3</label><br>
                            <label><input type="radio" name="q1"> C. 4</label>
                        </div>
                    </li>
                </ol>
            </div>
            <div style="margin-top: 1.5rem; display: flex; gap: 0.5rem;">
                <button type="button" class="btn primary" onclick="alert('Simulasi: Jawaban berhasil dikirim! Anda dapat mengulang kuis ini kapan saja.')">Kirim Jawaban</button>
                <a href="{{ route('cbt.index') }}" class="btn ghost">Selesai / Kembali</a>
            </div>
        </div>
    </section>
</div>
</body>
</html>
