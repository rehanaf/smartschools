@extends('admin.layout')

@section('title', 'Log Sinkronisasi')
@section('subtitle', 'Riwayat proses penarikan data dari sumber eksternal.')

@section('content')
    <section class="card">
        <div class="card-head">
            <form method="get" action="{{ route('admin.sync-runs.index') }}" class="toolbar">
                <select name="status" aria-label="Status">
                    <option value="">Semua status</option>
                    @foreach (['success' => 'Sukses', 'failed' => 'Gagal', 'running' => 'Berjalan'] as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                <select name="entity" aria-label="Entitas">
                    <option value="">Semua entitas</option>
                    @foreach ($entities as $item)
                        <option value="{{ $item }}" @selected($entity === $item)>{{ $item }}</option>
                    @endforeach
                </select>

                <select name="driver" aria-label="Driver">
                    <option value="">Semua driver</option>
                    <option value="api" @selected($driver === 'api')>API</option>
                    <option value="db" @selected($driver === 'db')>DB legacy</option>
                </select>

                <button type="submit" class="btn">Terapkan</button>
                @if ($status !== '' || $entity !== '' || $driver !== '')
                    <a class="btn ghost" href="{{ route('admin.sync-runs.index') }}">Reset</a>
                @endif
            </form>
            @include('admin.partials.export')
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mulai</th>
                        <th>Entitas</th>
                        <th>Driver</th>
                        <th>Status</th>
                        <th class="num">Total</th>
                        <th class="num">Baru</th>
                        <th class="num">Ubah</th>
                        <th class="num">Gagal</th>
                        <th>Sumber</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $run)
                        <tr>
                            <td class="tiny">{{ $run->started_at?->translatedFormat('d M Y H:i:s') ?? '—' }}</td>
                            <td>{{ $run->entity ?: '—' }}</td>
                            <td><span class="badge {{ $run->driver === 'api' ? 'info' : 'gray' }}">{{ $run->driver ?: '—' }}</span></td>
                            <td>
                                @php($tone = ['success' => 'ok', 'failed' => 'danger', 'running' => 'warn'][$run->status] ?? 'gray')
                                <span class="badge {{ $tone }}">{{ $run->status }}</span>
                            </td>
                            <td class="num">{{ number_format($run->total ?? 0, 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($run->created_count ?? 0, 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($run->updated_count ?? 0, 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($run->failed_count ?? 0, 0, ',', '.') }}</td>
                            <td class="tiny">{{ $run->source?->name ?? '—' }}</td>
                            <td class="actions-col">
                                <a class="link" href="{{ route('admin.sync-runs.show', $run) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="empty">Belum ada log sinkronisasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $rows->links('admin.partials.pagination') }}
    </section>
@endsection
