@extends('admin.layout')

@section('title', 'Profil Sekolah')
@section('subtitle', 'Identitas sekolah dan data pendukung untuk panel admin serta cetak laporan.')

@section('content')
    @include('admin.profile._tabs')

    <div class="profile-layout">
        <section class="card form-card">
            <form method="post" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="section-block">
                    <h3>Identitas Sekolah</h3>
                    <div class="form-grid">
                        <div class="field">
                            <label for="name">Nama sekolah <span class="req">*</span></label>
                            <input id="name" name="name" type="text" value="{{ old('name', $profile->name) }}" required maxlength="150">
                            @error('name')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="npsn">NPSN</label>
                            <input id="npsn" name="npsn" type="text" value="{{ old('npsn', $profile->npsn) }}" maxlength="30">
                        </div>
                        <div class="field">
                            <label for="ministry">Kementerian</label>
                            <input id="ministry" name="ministry" type="text" value="{{ old('ministry', $profile->ministry) }}" maxlength="50">
                        </div>
                        <div class="field">
                            <label for="motto">Motto / slogan</label>
                            <input id="motto" name="motto" type="text" value="{{ old('motto', $profile->motto) }}" maxlength="150">
                        </div>
                    </div>
                </div>

                <div class="section-block">
                    <h3>Alamat</h3>
                    <div class="form-grid">
                        <div class="field full">
                            <label for="address">Alamat jalan</label>
                            <input id="address" name="address" type="text" value="{{ old('address', $profile->address) }}" maxlength="255">
                        </div>
                        <div class="field">
                            <label for="village">Desa / kelurahan</label>
                            <input id="village" name="village" type="text" value="{{ old('village', $profile->village) }}" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="district">Kecamatan</label>
                            <input id="district" name="district" type="text" value="{{ old('district', $profile->district) }}" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="city">Kota / kabupaten</label>
                            <input id="city" name="city" type="text" value="{{ old('city', $profile->city) }}" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="province">Provinsi</label>
                            <input id="province" name="province" type="text" value="{{ old('province', $profile->province) }}" maxlength="100">
                        </div>
                    </div>
                </div>

                <div class="section-block">
                    <h3>Kontak</h3>
                    <div class="form-grid">
                        <div class="field">
                            <label for="phone">Telepon</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone', $profile->phone) }}" maxlength="30">
                        </div>
                        <div class="field">
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $profile->email) }}" maxlength="150">
                        </div>
                        <div class="field">
                            <label for="website">Website</label>
                            <input id="website" name="website" type="url" value="{{ old('website', $profile->website) }}" maxlength="255" placeholder="https://...">
                        </div>
                        <div class="field">
                            <label for="timezone">Zona waktu</label>
                            <select id="timezone" name="timezone">
                                @foreach (['Asia/Jakarta' => 'WIB — Asia/Jakarta', 'Asia/Makassar' => 'WITA — Asia/Makassar', 'Asia/Jayapura' => 'WIT — Asia/Jayapura'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('timezone', $profile->timezone ?: 'Asia/Jakarta') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="section-block">
                    <h3>Kepala Sekolah</h3>
                    <div class="form-grid">
                        <div class="field">
                            <label for="headmaster_name">Nama kepala sekolah</label>
                            <input id="headmaster_name" name="headmaster_name" type="text" value="{{ old('headmaster_name', $profile->headmaster_name) }}" maxlength="150">
                        </div>
                        <div class="field">
                            <label for="headmaster_nip">NIP kepala sekolah</label>
                            <input id="headmaster_nip" name="headmaster_nip" type="text" value="{{ old('headmaster_nip', $profile->headmaster_nip) }}" maxlength="30">
                        </div>
                    </div>
                </div>

                <div class="section-block">
                    <h3>Dokumen &amp; Tanda Tangan</h3>
                    <div class="form-grid">
                        @foreach ([
                            'logo' => ['label' => 'Logo sekolah', 'help' => 'Format JPG, PNG, GIF, atau WEBP. Maks. 4 MB.'],
                            'favicon' => ['label' => 'Favicon', 'help' => 'Ikon kecil pada tab browser. Maks. 2 MB.'],
                            'letterhead' => ['label' => 'Kop surat', 'help' => 'Gambar kop surat untuk cetak laporan. Maks. 4 MB.'],
                            'signature' => ['label' => 'TTD kepala sekolah', 'help' => 'Gambar tanda tangan kepala sekolah. Maks. 4 MB.'],
                            'stamp' => ['label' => 'Stempel', 'help' => 'Gambar stempel sekolah. Maks. 4 MB.'],
                        ] as $field => $meta)
                            <div class="field">
                                <label for="{{ $field }}">{{ $meta['label'] }}</label>
                                @if ($profile->imageUrl($field))
                                    <div class="image-preview">
                                        <img src="{{ $profile->imageUrl($field) }}" alt="{{ $meta['label'] }}">
                                    </div>
                                @endif
                                <input id="{{ $field }}" name="{{ $field }}" type="file" accept="image/*">
                                @error($field)<p class="field-error">{{ $message }}</p>@enderror
                                <p class="field-help">{{ $meta['help'] }} Biarkan kosong bila tidak ingin mengubah gambar.</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn primary">Simpan Profil</button>
                    <a class="btn ghost" href="{{ route('admin.dashboard') }}">Batal</a>
                </div>
            </form>
        </section>

        <aside class="card">
            <div class="card-head">
                <h2>Ringkasan</h2>
            </div>

            <ul class="mini-list">
                <li><span>Tahun ajaran aktif</span><strong>{{ $activeYear ? $activeYear->name.' — '.$activeYear->semester : 'Belum diset' }}</strong></li>
                <li><span>Jam sekolah</span><strong>{{ $hoursCount }} baris</strong></li>
                <li><span>Lokasi absensi</span><strong>{{ $locationsCount }} aktif</strong></li>
                <li><span>Zona waktu</span><strong>{{ $profile->timezone ?: 'Asia/Jakarta' }}</strong></li>
            </ul>

            <div class="note">
                Profil ini adalah salinan milik hub. Perubahan di sini <strong>tidak</strong> menulis balik ke
                Digisensi. Portal siswa/wali tetap membaca data langsung dari Digisensi.
            </div>
        </aside>
    </div>
@endsection
