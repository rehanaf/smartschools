@extends('admin.layout')

@section('title', 'Jadwal Mengajar')
@section('subtitle', 'Jadwal per kelas dan guru dengan deteksi bentrok otomatis.')

@section('actions')
@endsection

@section('content')
    <section class="card">
        <div class="card-head toolbar-head">
            <form method="get" action="{{ route('admin.schedules.index') }}" class="toolbar">
                <select name="class_id" aria-label="Kelas">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected($classId === $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>

                <select name="day" aria-label="Hari">
                    <option value="">Semua hari</option>
                    @foreach ($days as $item)
                        <option value="{{ $item }}" @selected($day === $item)>{{ $item }}</option>
                    @endforeach
                </select>

                <select name="employee_id" aria-label="Guru">
                    <option value="">Semua guru</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->pegawai_id }}" @selected($employeeId === $employee->pegawai_id)>{{ $employee->nama_lengkap }}</option>
                    @endforeach
                </select>

                <button type="submit" class="btn">Terapkan</button>
                @if ($classId || $day !== '' || $employeeId)
                    <a class="btn ghost" href="{{ route('admin.schedules.index') }}">Reset</a>
                @endif
            </form>

            <div class="toolbar">
                <span class="muted small">{{ $schedules->count() }} jadwal ditampilkan</span>
                @include('admin.partials.export')
            </div>
        </div>

        @if ($gridClass)
            <div class="week-grid">
                @foreach ($days as $item)
                    <div class="week-col">
                        <h3>{{ $item }}</h3>
                        @forelse ($grid->get($item, collect()) as $schedule)
                            <a class="lesson" href="{{ route('admin.schedules.edit', $schedule) }}">
                                <span class="lesson-time">{{ $schedule->timeRange() }}</span>
                                <strong>{{ $schedule->subject?->name ?? 'Mapel' }}</strong>
                                <small>{{ $schedule->employee?->nama_lengkap ?? 'Guru belum diset' }}</small>
                                @if ($schedule->room)
                                    <small class="muted">Ruang {{ $schedule->room }}</small>
                                @endif
                            </a>
                        @empty
                            <p class="week-empty">—</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
            <p class="chart-note">Klik kartu jadwal untuk mengubah. Grid menampilkan kelas <strong>{{ $gridClass->name }}</strong>.</p>
        @else
            <div class="note">
                Pilih satu kelas pada filter untuk melihat tampilan grid mingguan. Tabel di bawah menampilkan semua jadwal.
            </div>
        @endif
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Daftar Jadwal</h2>
            <div class="toolbar">
                <a class="btn primary" href="{{ route('admin.schedules.create') }}">+ Tambah</a>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Kelas</th>
                        <th>Mapel</th>
                        <th>Guru</th>
                        <th>Ruang</th>
                        <th>Status</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        <tr>
                            <td class="strong">{{ $schedule->day }}</td>
                            <td class="mono">{{ $schedule->timeRange() }}</td>
                            <td>{{ $schedule->schoolClass?->name ?? '—' }}</td>
                            <td>{{ $schedule->subject?->name ?? '—' }}</td>
                            <td class="tiny">{{ $schedule->employee?->nama_lengkap ?? '—' }}</td>
                            <td class="tiny">{{ $schedule->room ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $schedule->is_active ? 'ok' : 'gray' }}">
                                    {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="actions-col">
                                <a class="link" href="{{ route('admin.schedules.edit', $schedule) }}">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="8">Belum ada jadwal. Tambahkan manual atau impor draft dari Digisensi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
