@extends('admin.layout')

@section('title', 'Data Kehadiran Siswa')
@section('subtitle', 'Log absensi live dari Digisensi — pemantauan kehadiran harian.')

@section('actions')
    <a class="btn" href="{{ route('admin.academic.attendance.students', ['tanggal' => now()->toDateString()]) }}">Hari Ini</a>
    <a class="btn" href="{{ route('admin.academic.attendance.students', ['tanggal' => $date, 'kelas' => $kelas ?? '']) }}">Muat Ulang</a>
@endsection

@section('content')
    <section class="card">
        <div class="card-head toolbar-head">
            <form method="get" action="{{ route('admin.academic.attendance.students') }}" class="toolbar">
                <label class="inline-label">Tanggal
                    <input type="date" name="tanggal" value="{{ $date }}">
                </label>
                <label class="inline-label">Kelas
                    <select name="kelas">
                        <option value="">Semua Kelas</option>
                        @foreach ($classes ?? [] as $c)
                            <option value="{{ $c }}" {{ ($kelas ?? '') === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn primary">Tampilkan</button>
            </form>
            <div class="toolbar">
                <span class="muted small">{{ $date }} &middot; Menampilkan {{ count($records) }} catatan</span>
                @include('admin.partials.export')
            </div>
        </div>

        @unless ($available)
            <div class="alert danger" role="alert" style="margin: 1rem;">
                <strong>Tidak dapat terhubung ke Digisensi.</strong>
                Log kehadiran membaca sumber live. Periksa koneksi <code>DIGISENSI_DB_*</code> lalu muat ulang.
            </div>
        @endunless
    </section>

    @if ($available)
        <section class="card" style="margin-top: 1.5rem;">
            <div class="card-head">
                <h2>Log Kehadiran Siswa</h2>
                <span class="muted small">Catatan presensi masuk dan pulang</span>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu Masuk</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>NISN</th>
                            <th>Status Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $rec)
                            <tr>
                                <td class="strong">{{ $rec['absen_in'] ? substr($rec['absen_in'], 0, 8) : '—' }}</td>
                                <td>{{ $rec['name'] }}</td>
                                <td><span class="badge gray">{{ $rec['class'] ?: '—' }}</span></td>
                                <td>{{ $rec['nisn'] ?: '—' }}</td>
                                <td>
                                    <span class="badge {{ in_array($rec['status_masuk'], ['Terlambat', 'Telat']) ? 'warn' : 'ok' }}">
                                        {{ $rec['status_masuk'] ?: 'Hadir' }}
                                    </span>
                                </td>
                                <td>{{ $rec['absen_out'] ? substr($rec['absen_out'], 0, 8) : 'Belum' }}</td>
                                <td><span class="muted">{{ $rec['keterangan'] ?: '—' }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-row">Tidak ada catatan kehadiran siswa untuk tanggal dan kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
