@extends('admin.layout')

@section('title', 'Ubah Sumber Data')
@section('subtitle', $source->name)

@section('content')
    <section class="card form-card">
        <form method="post" action="{{ route('admin.sources.update', $source) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="field">
                    <label for="code">Kode <span class="req">*</span></label>
                    <input id="code" name="code" type="text" value="{{ old('code', $source->code) }}" required maxlength="50">
                    @error('code')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="name">Nama <span class="req">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $source->name) }}" required maxlength="100">
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="type">Tipe <span class="req">*</span></label>
                    <input id="type" name="type" type="text" value="{{ old('type', $source->type) }}" required maxlength="30">
                    @error('type')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="base_url">Base URL</label>
                    <input id="base_url" name="base_url" type="url" value="{{ old('base_url', $source->base_url) }}" maxlength="255" placeholder="https://contoh.sch.id">
                    @error('base_url')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field full">
                    <label for="config">Config (JSON)</label>
                    @php
                        $configValue = old('config', $source->config);
                        if (is_array($configValue)) {
                            $configValue = json_encode($configValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                        }
                    @endphp
                    <textarea id="config" name="config" rows="8" spellcheck="false">{{ $configValue }}</textarea>
                    @error('config')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="field-help">
                        Kunci yang dikenal: <code>api_base</code> dan <code>api_token</code> untuk Digisensi.
                        Kosongkan bila tidak ada konfigurasi tambahan.
                    </p>
                </div>

                <div class="field">
                    <label for="last_synced_at">Terakhir sinkronisasi</label>
                    <input id="last_synced_at" type="text" value="{{ $source->last_synced_at?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}" disabled>
                </div>

                <div class="field">
                    <input type="hidden" name="is_active" value="0">
                    <label class="check">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $source->is_active))>
                        <span>Sumber aktif</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn primary">Simpan</button>
                <a class="btn ghost" href="{{ route('admin.sources.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
