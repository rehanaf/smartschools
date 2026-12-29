@extends('admin.layout')

@section('title', 'Input Nilai per Mapel')
@section('subtitle', 'Input nilai massal per kelas dan mata pelajaran.')

@section('actions')
    <a class="btn" href="{{ route('admin.reports.index') }}">← Kembali ke Daftar Siswa</a>
@endsection

@section('content')
    <section class="card">
        <form method="get" action="{{ route('admin.reports.matrix-index') }}" class="toolbar">
            <select name="class_id" required aria-label="Kelas">
                <option value="">— Pilih kelas —</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId === $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>

            <select name="subject_id" required aria-label="Mata pelajaran">
                <option value="">— Pilih mapel —</option>
                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected($subjectId === $subject->id)>{{ $subject->name }}</option>
                @endforeach
            </select>

            <select name="academic_year" aria-label="Tahun ajaran">
                @foreach ($years as $item)
                    <option value="{{ $item }}" @selected($year === $item)>{{ $item }}</option>
                @endforeach
            </select>

            <select name="semester" aria-label="Semester">
                @foreach (\App\Http\Controllers\Admin\ReportCardController::SEMESTERS as $item)
                    <option value="{{ $item }}" @selected($semester === $item)>{{ $item }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn primary">Tampilkan</button>
        </form>
    </section>

    @if ($selectedClass && $selectedSubject)
        <section class="card">
            <div class="card-head">
                <h2>{{ $selectedClass->name }} — {{ $selectedSubject->name }}</h2>
                <span class="muted small">{{ $year }} · {{ $semester }} · {{ $rows->count() }} siswa</span>
            </div>

            @if ($rows->isEmpty())
                <p class="empty">Tidak ada siswa aktif di kelas ini.</p>
            @else
                <div class="toolbar" style="margin-bottom: 1rem; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <a class="btn" href="{{ route('admin.reports.matrix-template', [
                        'class_id' => $selectedClass->id,
                        'subject_id' => $selectedSubject->id,
                        'academic_year' => $year,
                        'semester' => $semester,
                    ]) }}">⬇ Download Template</a>

                    @include('admin.partials.export')

                    <form method="post" action="{{ route('admin.reports.matrix-import') }}" enctype="multipart/form-data"
                          class="toolbar" style="margin: 0; flex-wrap: wrap; gap: 0.5rem;">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                        <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">
                        <input type="hidden" name="academic_year" value="{{ $year }}">
                        <input type="hidden" name="semester" value="{{ $semester }}">
                        <input type="file" name="file" accept=".csv,text/csv" required aria-label="File import nilai">
                        <button type="submit" class="btn primary">Import Nilai</button>
                    </form>
                </div>
                <p class="muted small" style="margin-top: -0.5rem; margin-bottom: 1rem;">
                    Unduh template, isi kolom Tugas, UTS, dan UAS, lalu impor kembali. Nilai dicocokkan berdasarkan NISN atau nama siswa.
                </p>

                <form method="post" action="{{ route('admin.reports.matrix-store') }}">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
                    <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">
                    <input type="hidden" name="academic_year" value="{{ $year }}">
                    <input type="hidden" name="semester" value="{{ $semester }}">

                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Siswa</th>
                                    <th class="num">Tugas</th>
                                    <th class="num">UTS</th>
                                    <th class="num">UAS</th>
                                    <th class="num">Akhir</th>
                                    <th>Predikat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    @php($student = $row['student'])
                                    <tr data-score-row>
                                        <td>
                                            <strong>{{ $student->full_name }}</strong>
                                            <div class="tiny mono">{{ $student->nisn ?: 'NISN —' }}</div>
                                            <input type="hidden" name="scores[{{ $student->id }}][student_id]" value="{{ $student->id }}">
                                        </td>
                                        <td class="num">
                                            <input class="score-input" data-score="tugas" type="number" min="0" max="100" step="0.1"
                                                   name="scores[{{ $student->id }}][tugas]" value="{{ $row['tugas'] }}">
                                        </td>
                                        <td class="num">
                                            <input class="score-input" data-score="uts" type="number" min="0" max="100" step="0.1"
                                                   name="scores[{{ $student->id }}][uts]" value="{{ $row['uts'] }}">
                                        </td>
                                        <td class="num">
                                            <input class="score-input" data-score="uas" type="number" min="0" max="100" step="0.1"
                                                   name="scores[{{ $student->id }}][uas]" value="{{ $row['uas'] }}">
                                        </td>
                                        <td class="num strong" data-final>{{ $row['final'] ?? '—' }}</td>
                                        <td data-letter>
                                            @if ($row['letter'])
                                                <span class="badge {{ $row['letter'] === 'D' ? 'danger' : ($row['letter'] === 'C' ? 'warn' : 'ok') }}">{{ $row['letter'] }}</span>
                                            @else
                                                <span class="muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="muted small" style="margin-top: 0.75rem;">Nilai akhir adalah rata-rata Tugas, UTS, dan UAS dengan bobot sama (100/3).</p>

                    <div class="form-actions" style="margin-top: 1rem;">
                        <button type="submit" class="btn primary">Simpan Nilai</button>
                    </div>
                </form>
            @endif
        </section>
    @endif

    @include('admin.reports._grade-script')
@endsection
