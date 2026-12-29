@extends('admin.layout')

@section('title', 'Tahun Ajaran')
@section('subtitle', 'Tahun ajaran dan semester aktif untuk jadwal serta e-raport.')

@section('actions')
    <a class="btn" href="{{ route('admin.profile.edit') }}">← Profil Sekolah</a>
@endsection

@section('content')
    @include('admin.profile._tabs')

    <section class="card">
        <div class="card-head">
            <h2>Tambah Tahun Ajaran</h2>
        </div>

        <form method="post" action="{{ route('admin.profile.years.store') }}" class="toolbar">
            @csrf
            <input type="text" name="name" value="{{ old('name') }}" required maxlength="9"
                   placeholder="2026/2027" aria-label="Tahun ajaran" style="width: 130px;">
            <select name="semester" required aria-label="Semester">
                @foreach (['Ganjil', 'Genap'] as $semester)
                    <option value="{{ $semester }}" @selected(old('semester', 'Ganjil') === $semester)>{{ $semester }}</option>
                @endforeach
            </select>
            <input type="date" name="start_date" value="{{ old('start_date') }}" aria-label="Mulai">
            <input type="date" name="end_date" value="{{ old('end_date') }}" aria-label="Selesai">
            <button type="submit" class="btn primary">Tambah</button>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Daftar Tahun Ajaran</h2>
            <div class="toolbar">
                <span class="muted small">{{ $years->count() }} data</span>
                @include('admin.partials.export')
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tahun</th>
                        <th>Semester</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($years as $year)
                        <tr>
                            <td class="strong">{{ $year->name }}</td>
                            <td>{{ $year->semester }}</td>
                            <td class="tiny">
                                {{ $year->start_date?->format('d M Y') ?? '—' }}
                                —
                                {{ $year->end_date?->format('d M Y') ?? '—' }}
                            </td>
                            <td>
                                <span class="badge {{ $year->is_active ? 'ok' : 'gray' }}">
                                    {{ $year->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="actions-col">
                                @if (! $year->is_active)
                                    <button type="submit" form="activate-year-{{ $year->id }}" class="link">Aktifkan</button>
                                    <span class="muted"> · </span>
                                @endif
                                <button type="submit" form="del-year-{{ $year->id }}" class="link danger-link"
                                        onclick="return confirm('Hapus tahun ajaran ini?')">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="5">Belum ada tahun ajaran. Tambahkan melalui formulir di atas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @foreach ($years as $year)
            @if (! $year->is_active)
                <form id="activate-year-{{ $year->id }}" method="post" action="{{ route('admin.profile.years.activate', $year) }}" class="hidden-form">
                    @csrf
                </form>
            @endif
            <form id="del-year-{{ $year->id }}" method="post" action="{{ route('admin.profile.years.destroy', $year) }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </section>
@endsection
