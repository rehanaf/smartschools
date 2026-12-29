@extends('admin.layout')

@section('title', 'Lokasi Absensi')
@section('subtitle', 'Titik dan radius geofence yang dipakai untuk presensi.')

@section('actions')
@endsection

@section('content')
    @include('admin.profile._tabs')

    <section class="card">
        <div class="card-head">
            <h2>Lokasi Terdaftar</h2>
            <div class="toolbar">
                <span class="muted small">{{ $locations->count() }} lokasi</span>
                @include('admin.partials.export')
                <a class="btn sm primary" href="{{ route('admin.profile.locations.create') }}">+ Tambah</a>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Alamat</th>
                        <th>Koordinat</th>
                        <th class="num">Radius</th>
                        <th>Status</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($locations as $location)
                        <tr>
                            <td class="strong">{{ $location->name }}</td>
                            <td class="tiny">{{ $location->address ?: '—' }}</td>
                            <td class="mono tiny">{{ $location->latitude }}, {{ $location->longitude }}</td>
                            <td class="num">{{ number_format($location->radius, 0, ',', '.') }} m</td>
                            <td>
                                <span class="badge {{ $location->is_active ? 'ok' : 'gray' }}">
                                    {{ $location->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="actions-col">
                                <a class="link" href="{{ route('admin.profile.locations.edit', $location) }}">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="6">Belum ada lokasi. Tambahkan melalui tombol Tambah Lokasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="note">
            Radius dalam meter. Contoh dari Digisensi: 75 m. Perubahan di hub tidak mengubah konfigurasi Digisensi.
        </div>
    </section>
@endsection
