@extends('admin.layout')

@section('title', 'Manajemen Izin & Sakit Siswa')
@section('subtitle', 'Persetujuan dan pencatatan izin / sakit siswa.')

@section('actions')
    <a class="btn primary" href="{{ route('admin.permissions.student.index') }}">Izin Siswa @include('admin.permissions._pending-count', ['count' => \App\Models\StudentPermission::pending()->count()])</a>
    <a class="btn" href="{{ route('admin.permissions.employee.index') }}">Izin Pegawai @include('admin.permissions._pending-count', ['count' => \App\Models\EmployeePermission::pending()->count()])</a>
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <h2>Daftar Izin & Sakit Siswa</h2>
            <form method="get" class="search-form">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama siswa / alasan..." aria-label="Cari">
                <select name="status" onchange="this.form.submit()" class="select small" aria-label="Status">
                    <option value="">Semua status</option>
                    <option value="PENDING" @selected(request('status') === 'PENDING')>Menunggu</option>
                    <option value="Y" @selected(request('status') === 'Y')>Disetujui</option>
                    <option value="N" @selected(request('status') === 'N')>Ditolak</option>
                </select>
                @if($search !== '' || request()->filled('status'))
                    <a href="{{ route('admin.permissions.student.index') }}" class="btn">Reset</a>
                @endif
            </form>
            @include('admin.partials.export')
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal Pengajuan</th>
                        <th>Siswa</th>
                        <th>Kelas</th>
                        <th>Alasan</th>
                        <th>Durasi</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permissions as $p)
                        <tr>
                            <td class="mono">{{ $p->date?->format('Y-m-d') ?? $p->tanggal?->format('Y-m-d') }}</td>
                            <td class="strong">{{ $p->nama_lengkap ?? $p->student?->full_name }}</td>
                            <td>{{ $p->student?->schoolClass?->name ?? '—' }}</td>
                            <td><span class="badge {{ $p->alasan === 'Sakit' ? 'warn' : 'info' }}">{{ $p->alasan }}</span></td>
                            <td class="mono">{{ $p->tanggal?->format('Y-m-d') }} s.d {{ $p->tanggal_selesai?->format('Y-m-d') }}</td>
                            <td>
                                {{ $p->keterangan ?: '—' }}
                                @if ($p->attachmentPath())
                                    <br><a class="link" href="{{ route('admin.permissions.student.attachment', $p) }}" target="_blank" rel="noopener">Lihat surat</a>
                                @endif
                            </td>
                            <td>
                                <form method="post" action="{{ route('admin.permissions.student.status', $p) }}" class="inline-form">
                                    @csrf
                                    @method('PUT')
                                    @if ($p->status === 'PENDING')
                                        <span class="toolbar">
                                            <button type="submit" name="status" value="Y" class="btn primary sm">Setujui</button>
                                            <button type="submit" name="status" value="N" class="btn danger-ghost sm">Tolak</button>
                                        </span>
                                    @else
                                        <select name="status" onchange="this.form.submit()" class="select small">
                                            <option value="Y" @selected($p->status === 'Y')>Disetujui</option>
                                            <option value="PENDING" @selected($p->status === 'PENDING')>Menunggu</option>
                                            <option value="N" @selected($p->status === 'N')>Ditolak</option>
                                        </select>
                                    @endif
                                </form>
                            </td>
                            <td class="actions-col">
                                <button type="submit" form="del-p-{{ $p->izin_id }}" class="link danger-link"
                                        onclick="return confirm('Hapus izin ini?')">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="8">Belum ada pengajuan izin siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $permissions->links('admin.partials.pagination') }}

        @foreach ($permissions as $p)
            <form id="del-p-{{ $p->izin_id }}" method="post" action="{{ route('admin.permissions.student.destroy', $p) }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Catat Pengajuan Izin Siswa</h2>
        </div>

        <form method="post" action="{{ route('admin.permissions.student.store') }}" class="form-grid">
            @csrf
            <div class="field">
                <label>Siswa</label>
                <select name="user_id" required class="select">
                    <option value="">-- Pilih Siswa --</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->full_name }} (NISN: {{ $student->nisn ?? '-' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Alasan</label>
                <select name="alasan" required class="select">
                    <option value="Sakit">Sakit</option>
                    <option value="Izin">Izin</option>
                    <option value="Dispen">Dispensasi / Kegiatan</option>
                </select>
            </div>

            <div class="field">
                <label>Tanggal Mulai</label>
                <input type="date" name="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}">
            </div>

            <div class="field">
                <label>Tanggal Selesai</label>
                <input type="date" name="tanggal_selesai" required value="{{ old('tanggal_selesai', now()->format('Y-m-d')) }}">
            </div>

            <div class="field">
                <label>Status Persetujuan</label>
                <select name="status" required class="select">
                    <option value="Y">Disetujui (Y)</option>
                    <option value="PENDING">Menunggu</option>
                    <option value="N">Ditolak (N)</option>
                </select>
            </div>

            <div class="field">
                <label>Keterangan / Catatan</label>
                <input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="150" placeholder="Keterangan tambahan...">
            </div>

            <div class="field full">
                <button type="submit" class="btn primary">Simpan Pengajuan Izin</button>
            </div>
        </form>
    </section>
@endsection
