@extends('admin.layout')

@section('title', 'Edit Nilai Siswa')
@section('subtitle', $student->full_name.' · '.( $student->schoolClass?->name ?? 'Tanpa kelas' ).' · NISN '.($student->nisn ?: '—'))

@section('actions')
    <a class="btn" href="{{ route('admin.reports.index') }}">← Kembali ke Daftar Siswa</a>
    <a class="btn primary" href="{{ route('admin.reports.show', ['student' => $student, 'academic_year' => $year, 'semester' => $semester]) }}">Cetak Raport</a>
@endsection

@section('content')
    <section class="card">
        <form method="get" action="{{ route('admin.reports.edit-student', $student) }}" class="toolbar" style="margin-bottom: 1.5rem;">
            <label class="inline-label">Tahun Ajaran
                <select name="academic_year" aria-label="Tahun ajaran">
                    @foreach ($years as $item)
                        <option value="{{ $item }}" @selected($year === $item)>{{ $item }}</option>
                    @endforeach
                </select>
            </label>

            <label class="inline-label">Semester
                <select name="semester" aria-label="Semester">
                    @foreach (\App\Http\Controllers\Admin\ReportCardController::SEMESTERS as $item)
                        <option value="{{ $item }}" @selected($semester === $item)>{{ $item }}</option>
                    @endforeach
                </select>
            </label>

            <button type="submit" class="btn">Muat</button>
            @include('admin.partials.export')
        </form>

        <form method="post" action="{{ route('admin.reports.update-student', $student) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="academic_year" value="{{ $year }}">
            <input type="hidden" name="semester" value="{{ $semester }}">

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mata Pelajaran</th>
                            <th class="num">Tugas</th>
                            <th class="num">UTS</th>
                            <th class="num">UAS</th>
                            <th class="num">Nilai Akhir</th>
                            <th>Predikat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $index => $row)
                            <tr data-score-row>
                                <td class="strong">
                                    {{ $row['subject']->name }}
                                    <input type="hidden" name="scores[{{ $index }}][subject_id]" value="{{ $row['subject']->id }}">
                                </td>
                                <td class="num">
                                    <input class="score-input" data-score="tugas" type="number" min="0" max="100" step="0.1"
                                           name="scores[{{ $index }}][tugas]" value="{{ $row['tugas'] }}">
                                </td>
                                <td class="num">
                                    <input class="score-input" data-score="uts" type="number" min="0" max="100" step="0.1"
                                           name="scores[{{ $index }}][uts]" value="{{ $row['uts'] }}">
                                </td>
                                <td class="num">
                                    <input class="score-input" data-score="uas" type="number" min="0" max="100" step="0.1"
                                           name="scores[{{ $index }}][uas]" value="{{ $row['uas'] }}">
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

            <div class="form-actions" style="margin-top: 1.5rem;">
                <button type="submit" class="btn primary">Simpan Semua Nilai Siswa</button>
            </div>
        </form>
    </section>

    @include('admin.reports._grade-script')
@endsection
