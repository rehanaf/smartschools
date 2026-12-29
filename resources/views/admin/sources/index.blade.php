@extends('admin.layout')

@section('title', 'Sumber Data')
@section('subtitle', 'Konfigurasi integrasi Digisensi, Moodle, dan gateway WhatsApp.')

@section('content')
    <section class="card">
        <div class="card-head">
            <h2>Integrasi Terdaftar</h2>
            <div class="toolbar">
                <span class="muted small">Token API disimpan pada kolom <code>config</code>.</span>
                @include('admin.partials.export')
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Sumber</th>
                        <th>Tipe</th>
                        <th>Base URL</th>
                        <th class="num">Peta</th>
                        <th class="num">Sync</th>
                        <th>Terakhir sync</th>
                        <th>Status</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $source)
                        <tr>
                            <td>
                                <strong>{{ $source->name }}</strong><br>
                                <span class="mono tiny">{{ $source->code }}</span>
                            </td>
                            <td><span class="badge info">{{ $source->type }}</span></td>
                            <td class="tiny mono">{{ $source->base_url ?: '—' }}</td>
                            <td class="num">{{ number_format($source->external_maps_count, 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($source->sync_runs_count, 0, ',', '.') }}</td>
                            <td class="tiny">{{ $source->last_synced_at?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}</td>
                            <td>
                                <span class="badge {{ $source->is_active ? 'ok' : 'gray' }}">
                                    {{ $source->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="actions-col">
                                <a class="link" href="{{ route('admin.sources.edit', $source) }}">Ubah</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="note">
            Sinkronisasi master Digisensi dijalankan dari dashboard. Portal siswa dan wali tetap membaca
            langsung dari Digisensi sehingga tidak bergantung pada hasil sinkronisasi.
        </div>
    </section>
@endsection
