@extends('admin.layout')

@section('title', $location->exists ? 'Ubah Lokasi' : 'Tambah Lokasi')
@section('subtitle', $location->exists ? $location->name : 'Lokasi absensi baru')

@section('content')
    <section class="card form-card">
        <form method="post" action="{{ $action }}">
            @csrf
            @if (! in_array($method, ['GET', 'POST'], true))
                @method($method)
            @endif

            <div class="form-grid">
                <div class="field full">
                    <label for="name">Nama lokasi <span class="req">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $location->name) }}" required maxlength="100">
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field full">
                    <label for="address">Alamat</label>
                    <input id="address" name="address" type="text" value="{{ old('address', $location->address) }}" maxlength="255">
                </div>

                <div class="field">
                    <label for="latitude">Latitude <span class="req">*</span></label>
                    <input id="latitude" name="latitude" type="text" value="{{ old('latitude', $location->latitude) }}" required placeholder="-6.736441">
                    @error('latitude')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="longitude">Longitude <span class="req">*</span></label>
                    <input id="longitude" name="longitude" type="text" value="{{ old('longitude', $location->longitude) }}" required placeholder="108.535901">
                    @error('longitude')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="radius">Radius (meter) <span class="req">*</span></label>
                    <input id="radius" name="radius" type="number" min="10" max="1000" value="{{ old('radius', $location->radius ?? 75) }}" required>
                    @error('radius')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <input type="hidden" name="is_active" value="0">
                    <label class="check">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $location->is_active ?? true))>
                        <span>Lokasi aktif</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn primary">Simpan</button>
                <a class="btn ghost" href="{{ route('admin.profile.locations.index') }}">Batal</a>

                @if (! empty($deleteUrl))
                    <span class="spacer"></span>
                    <button type="submit" form="delete-location" class="btn danger-ghost"
                            onclick="return confirm('Hapus lokasi ini?')">Hapus</button>
                @endif
            </div>
        </form>

        @if (! empty($deleteUrl))
            <form id="delete-location" method="post" action="{{ $deleteUrl }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </section>
@endsection
