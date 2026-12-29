@extends('admin.layout')

@section('title', 'Raport Siswa')
@section('subtitle', ($school->name ?? 'Sekolah').' · '.$year.' · '.$semester)

@section('actions')
    <button type="button" class="btn sm primary" onclick="window.print()">Cetak</button>
    @include('admin.partials.export', ['exportRoute' => 'admin.reports.student-export', 'exportParams' => ['student' => $student]])
    <a class="btn sm" href="{{ route('admin.reports.index', ['class_id' => $student->class_id, 'academic_year' => $year, 'semester' => $semester]) }}">← Kembali</a>
@endsection

@section('content')
    <section class="card raport-sheet">
        <header class="raport-head">
            <div>
                <h2>{{ $school->name ?? 'Sekolah' }}</h2>
                <p class="tiny">{{ $school->addressLine() ?: 'Alamat sekolah belum diisi' }}</p>
                <p class="tiny">
                    NPSN {{ $school->npsn ?: '—' }}
                    @if ($school->phone) · {{ $school->phone }} @endif
                    @if ($school->email) · {{ $school->email }} @endif
                </p>
            </div>
            <div class="raport-title">
                <span>Laporan Hasil Belajar</span>
                <strong>{{ $year }} — {{ $semester }}</strong>
            </div>
        </header>

        <dl class="raport-identity">
            <div><dt>Nama siswa</dt><dd>{{ $student->full_name }}</dd></div>
            <div><dt>NISN</dt><dd class="mono">{{ $student->nisn ?: '—' }}</dd></div>
            <div><dt>NIS</dt><dd class="mono">{{ $student->nis ?: '—' }}</dd></div>
            <div><dt>Kelas</dt><dd>{{ $student->schoolClass?->name ?? '—' }}</dd></div>
        </dl>

        <div class="table-wrap">
            <table class="table raport-table">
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
                    @foreach ($rows as $row)
                        <tr>
                            <td class="strong">{{ $row['subject']->name }}</td>
                            <td class="num">{{ $row['tugas'] ?? '—' }}</td>
                            <td class="num">{{ $row['uts'] ?? '—' }}</td>
                            <td class="num">{{ $row['uas'] ?? '—' }}</td>
                            <td class="num strong">{{ $row['final'] ?? '—' }}</td>
                            <td>
                                @if ($row['letter'])
                                    <span class="badge {{ $row['letter'] === 'D' ? 'danger' : ($row['letter'] === 'C' ? 'warn' : 'ok') }}">{{ $row['letter'] }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">Rata-rata nilai akhir</th>
                        <th class="num">{{ $average ?? '—' }}</th>
                        <th>
                            @php($averageLetter = $average === null ? null : ($average >= 90 ? 'A' : ($average >= 80 ? 'B' : ($average >= 70 ? 'C' : 'D'))))
                            @if ($averageLetter)
                                <span class="badge {{ $averageLetter === 'D' ? 'danger' : ($averageLetter === 'C' ? 'warn' : 'ok') }}">{{ $averageLetter }}</span>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($attendance)
            <div class="raport-attendance">
                <h3>Kehadiran {{ $attendance['month']['label'] }}</h3>
                <div class="attendance-grid">
                    <div><span>Hari sekolah</span><strong>{{ $attendance['month']['school_days'] }}</strong></div>
                    <div><span>Hadir</span><strong>{{ $attendance['month']['present_days'] }}</strong></div>
                    <div><span>Terlambat</span><strong>{{ $attendance['month']['late_count'] }}</strong></div>
                    <div><span>Izin / sakit</span><strong>{{ $attendance['month']['izin_days'] }}</strong></div>
                    <div><span>Alpha</span><strong>{{ $attendance['month']['alpha_days'] }}</strong></div>
                </div>
                <p class="tiny muted">Data kehadiran dibaca live dari Digisensi.</p>
            </div>
        @endif

        <footer class="raport-foot">
            <div>
                <p class="tiny">Catatan wali kelas</p>
                <div class="signature-line"></div>
            </div>
            <div class="raport-sign">
                <p class="tiny">Cirebon, {{ now()->translatedFormat('d F Y') }}</p>
                <p class="tiny">Kepala Sekolah</p>
                <div class="signature-space"></div>
                <p class="strong">{{ $school->headmaster_name ?: '________________' }}</p>
                <p class="tiny mono">NIP {{ $school->headmaster_nip ?: '—' }}</p>
            </div>
        </footer>
    </section>

    <div class="note no-print">
        Raport menampilkan seluruh mapel pada master. Nilai kosong berarti guru belum mengisi komponen tersebut.
        Untuk mengubah, buka <a href="{{ route('admin.reports.index', ['class_id' => $student->class_id, 'academic_year' => $year, 'semester' => $semester]) }}">input nilai kelas</a>.
    </div>
@endsection
