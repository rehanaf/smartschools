@extends('admin.layout')

@section('title', 'Master Jenis Pelanggaran')
@section('subtitle', 'Pengaturan daftar pelanggaran beserta bobot poin sanksi.')

@section('actions')
    <a class="btn" href="{{ route('admin.violations.index') }}">← Kembali ke Pelanggaran Siswa</a>
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <h2>Tambah Jenis Pelanggaran Baru</h2>
        </div>

        <form method="post" action="{{ route('admin.violations.types.store') }}" class="toolbar">
            @csrf
            <input type="text" name="violation_types" value="{{ old('violation_types') }}" required placeholder="Nama / Bentuk Pelanggaran" style="min-width: 280px;">
            <input type="number" name="bobot" value="{{ old('bobot', 5) }}" required min="0" placeholder="Bobot Poin" style="max-width: 140px;">
            <button type="submit" class="btn primary">Tambah</button>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Daftar Jenis Pelanggaran</h2>
            <div class="toolbar">
                <span class="muted small">{{ number_format($types->total(), 0, ',', '.') }} data</span>
                @include('admin.partials.export')
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Bentuk Pelanggaran</th>
                        <th>Bobot Poin</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($types as $vt)
                        <tr>
                            <td class="mono">{{ $vt->bentuk_pelanggaran_id }}</td>
                            <td class="strong">{{ $vt->violation_types }}</td>
                            <td class="mono"><span class="badge warn">{{ $vt->bobot }} Poin</span></td>
                            <td class="actions-col">
                                <button type="submit" form="del-vt-{{ $vt->bentuk_pelanggaran_id }}" class="link danger-link"
                                        onclick="return confirm('Hapus jenis pelanggaran ini?')">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="4">Belum ada jenis pelanggaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $types->links('admin.partials.pagination') }}

        @foreach ($types as $vt)
            <form id="del-vt-{{ $vt->bentuk_pelanggaran_id }}" method="post" action="{{ route('admin.violations.types.destroy', $vt) }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </section>
@endsection
