@extends('admin.layout')

@section('title', 'Data Kehadiran Pegawai')
@section('subtitle', 'Log absensi harian guru dan tenaga kependidikan SMAN 7 Cirebon.')

@section('actions')
    <a class="btn" href="{{ route('admin.academic.attendance.teachers', ['tanggal' => now()->toDateString()]) }}">Hari Ini</a>
    <a class="btn" href="{{ route('admin.academic.attendance.teachers', ['tanggal' => $date]) }}">Muat Ulang</a>
@endsection

@section('content')
    <section class="card">
        <div class="card-head toolbar-head">
            <form method="get" action="{{ route('admin.academic.attendance.teachers') }}" class="toolbar">
                <label class="inline-label">Tanggal
                    <input type="date" name="tanggal" value="{{ $date }}">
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
                <h2>Log Kehadiran Pegawai</h2>
                <span class="muted small">Catatan presensi masuk dan pulang</span>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu Masuk</th>
                            <th>Nama Pegawai</th>
                            <th>NIP</th>
                            <th>Jabatan</th>
                            <th>Status Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $r)
                            <tr>
                                <td class="strong">{{ $r['absen_in'] ? substr($r['absen_in'], 0, 8) : '—' }}</td>
                                <td><strong>{{ $r['name'] }}</strong></td>
                                <td><code>{{ $r['nip'] }}</code></td>
                                <td>{{ $r['jabatan'] }}</td>
                                <td>
                                    @if (in_array($r['status_masuk'], ['Hadir', 'Tepat Waktu']))
                                        <span class="badge ok">{{ $r['status_masuk'] }}</span>
                                    @elseif (in_array($r['status_masuk'], ['Terlambat', 'Telat']))
                                        <span class="badge warn">{{ $r['status_masuk'] }}</span>
                                    @else
                                        <span class="badge gray">{{ $r['status_masuk'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $r['absen_out'] ? substr($r['absen_out'], 0, 8) : 'Belum' }}</td>
                                <td><span class="muted">{{ $r['keterangan'] }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-row">Tidak ada catatan kehadiran pegawai untuk tanggal ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
