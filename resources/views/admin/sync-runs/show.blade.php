@extends('admin.layout')

@section('title', 'Detail Sinkronisasi')
@section('subtitle', 'Log #' . $run->id)

@section('content')
    <section class="card">
        <div class="card-head">
            <h2>{{ $run->entity ?: 'Sinkronisasi' }}</h2>
            @php($tone = ['success' => 'ok', 'failed' => 'danger', 'running' => 'warn'][$run->status] ?? 'gray')
            <span class="badge {{ $tone }}">{{ $run->status }}</span>
        </div>

        <dl class="detail-grid">
            <div><dt>Sumber</dt><dd>{{ $run->source?->name ?? '—' }}</dd></div>
            <div><dt>Driver</dt><dd>{{ $run->driver ?: '—' }}</dd></div>
            <div><dt>Mulai</dt><dd>{{ $run->started_at?->translatedFormat('d M Y H:i:s') ?? '—' }}</dd></div>
            <div><dt>Selesai</dt><dd>{{ $run->finished_at?->translatedFormat('d M Y H:i:s') ?? '—' }}</dd></div>
            <div><dt>Durasi</dt><dd>{{ $run->started_at && $run->finished_at ? $run->started_at->diffForHumans($run->finished_at, true) : '—' }}</dd></div>
            <div><dt>Total</dt><dd>{{ number_format($run->total ?? 0, 0, ',', '.') }}</dd></div>
            <div><dt>Baru</dt><dd>{{ number_format($run->created_count ?? 0, 0, ',', '.') }}</dd></div>
            <div><dt>Diperbarui</dt><dd>{{ number_format($run->updated_count ?? 0, 0, ',', '.') }}</dd></div>
            <div><dt>Gagal</dt><dd>{{ number_format($run->failed_count ?? 0, 0, ',', '.') }}</dd></div>
        </dl>

        @if ($run->message)
            <div class="note">{{ $run->message }}</div>
        @endif

        @if (! empty($run->meta))
            <h3 class="section-title">Meta</h3>
            <pre class="code-block">{{ json_encode($run->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
        @endif

        <div class="form-actions">
            <a class="btn ghost" href="{{ route('admin.sync-runs.index') }}">← Kembali ke log</a>
            @if ($run->source)
                <a class="btn" href="{{ route('admin.sources.edit', $run->source) }}">Ubah sumber</a>
            @endif
        </div>
    </section>
@endsection
