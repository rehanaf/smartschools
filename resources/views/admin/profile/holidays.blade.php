@extends('admin.layout')

@section('title', 'Hari Libur')
@section('subtitle', 'Tanggal libur dipakai untuk menghitung hari sekolah efektif dan Alpha.')

@section('actions')
    <a class="btn" href="{{ route('admin.profile.edit') }}">← Profil Sekolah</a>
@endsection

@section('content')
    @include('admin.profile._tabs')

    <section class="card">
        <div class="card-head">
            <h2>Tambah Hari Libur</h2>
        </div>

        <form method="post" action="{{ route('admin.profile.holidays.store') }}" class="toolbar">
            @csrf
            <input type="date" name="date" value="{{ old('date') }}" required aria-label="Tanggal">
            <input type="text" name="name" value="{{ old('name') }}" required maxlength="150"
                   placeholder="Keterangan libur" aria-label="Keterangan" style="min-width: 260px;">

            <input type="hidden" name="is_national" value="0">
            <label class="check">
                <input type="checkbox" name="is_national" value="1" @checked(old('is_national', true))>
                <span>Libur nasional</span>
            </label>

            <button type="submit" class="btn primary">Tambah</button>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Daftar Libur</h2>
            <div class="toolbar">
                <span class="muted small">{{ number_format($holidays->total(), 0, ',', '.') }} data</span>
                @include('admin.partials.export')
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th>Keterangan</th>
                        <th>Jenis</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($holidays as $holiday)
                        <tr>
                            <td class="mono">{{ $holiday->date?->format('Y-m-d') }}</td>
                            <td>{{ $holiday->date?->translatedFormat('l') }}</td>
                            <td class="strong">{{ $holiday->name }}</td>
                            <td>
                                <span class="badge {{ $holiday->is_national ? 'info' : 'gray' }}">
                                    {{ $holiday->is_national ? 'Nasional' : 'Sekolah' }}
                                </span>
                            </td>
                            <td class="actions-col">
                                <button type="submit" form="del-holiday-{{ $holiday->id }}" class="link danger-link"
                                        onclick="return confirm('Hapus hari libur ini?')">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="5">Belum ada hari libur.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $holidays->links('admin.partials.pagination') }}

        @foreach ($holidays as $holiday)
            <form id="del-holiday-{{ $holiday->id }}" method="post" action="{{ route('admin.profile.holidays.destroy', $holiday) }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </section>
@endsection
