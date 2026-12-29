@extends('admin.layout')

@section('title', 'Pelanggaran & BK Siswa')
@section('subtitle', 'Pencatatan pelanggaran, bobot poin, dan sanksi disiplin siswa.')

@section('actions')
    <a class="btn" href="{{ route('admin.violations.types.index') }}">⚙ Master Jenis Pelanggaran</a>
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <h2>Catat Pelanggaran Siswa</h2>
        </div>

        <form method="post" action="{{ route('admin.violations.store') }}" class="form-grid">
            @csrf
            <div class="field">
                <label>Siswa</label>
                <select name="user_id" required class="select">
                    <option value="">-- Pilih Siswa --</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->full_name }} (NISN: {{ $student->nisn ?? '-' }}, Kelas: {{ $student->schoolClass?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Bentuk / Jenis Pelanggaran</label>
                <select name="bentuk_pelanggaran_id" required class="select">
                    <option value="">-- Pilih Pelanggaran & Poin --</option>
                    @foreach ($violationTypes as $vt)
                        <option value="{{ $vt->bentuk_pelanggaran_id }}">{{ $vt->violation_types }} (Poin: {{ $vt->bobot }})</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Tanggal</label>
                <input type="date" name="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}">
            </div>

            <div class="field full">
                <button type="submit" class="btn primary">Simpan Pelanggaran</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Riwayat Pelanggaran Siswa</h2>
            <form method="get" class="search-form">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama siswa / jenis pelanggaran..." aria-label="Cari">
                @if($search !== '')
                    <a href="{{ route('admin.violations.index') }}" class="btn">Reset</a>
                @endif
            </form>
            @include('admin.partials.export')
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Siswa</th>
                        <th>NISN</th>
                        <th>Kelas</th>
                        <th>Jenis Pelanggaran</th>
                        <th>Poin</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($violations as $v)
                        <tr>
                            <td class="mono">{{ $v->tanggal?->format('Y-m-d') }}</td>
                            <td class="strong">{{ $v->student?->full_name ?? 'Siswa #'.$v->user_id }}</td>
                            <td class="mono">{{ $v->student?->nisn ?? '—' }}</td>
                            <td>{{ $v->kelas ?? $v->student?->schoolClass?->name ?? '—' }}</td>
                            <td>{{ $v->violation_types ?? $v->violationType?->violation_types ?? '—' }}</td>
                            <td class="mono"><span class="badge warn">{{ $v->bobot }} Poin</span></td>
                            <td class="actions-col">
                                <button type="submit" form="del-v-{{ $v->pelanggaran_id }}" class="link danger-link"
                                        onclick="return confirm('Hapus catatan pelanggaran ini?')">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="7">Belum ada data pelanggaran siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $violations->links('admin.partials.pagination') }}

        @foreach ($violations as $v)
            <form id="del-v-{{ $v->pelanggaran_id }}" method="post" action="{{ route('admin.violations.destroy', $v) }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </section>
@endsection
