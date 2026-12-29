@extends('portal.app')

@php
    $mapLocations = $locations->map(fn ($location) => [
        'name' => $location->name,
        'lat' => (float) $location->latitude,
        'lon' => (float) $location->longitude,
        'radius' => (int) $location->radius,
    ])->values();
    $type = in_array(request()->query('tipe'), ['masuk', 'pulang'], true)
        ? request()->query('tipe')
        : ($alreadyIn ? 'pulang' : 'masuk');
    $blockedMessage = match (true) {
        $locations->isEmpty() => 'Titik lokasi absensi aktif belum diatur. Hubungi admin sekolah.',
        $type === 'masuk' && $alreadyIn => 'Anda sudah presensi masuk pukul '.substr($todayRecord->absen_in, 0, 5).'.',
        $type === 'pulang' && $alreadyOut => 'Anda sudah presensi pulang pukul '.substr($todayRecord->absen_out, 0, 5).'.',
        $type === 'pulang' && ! $alreadyIn => 'Anda belum presensi masuk hari ini.',
        default => null,
    };
    $heading = $type === 'masuk' ? 'Presensi Masuk' : 'Presensi Pulang';
@endphp

@section('title', $heading)

@section('head')
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@endsection

@section('body')
    <main class="fixed inset-0 flex flex-col bg-slate-900">
        <header class="absolute top-0 inset-x-0 z-[500] p-4 flex items-center justify-between pointer-events-none">
            <a href="{{ route('portal.dashboard') }}" aria-label="Kembali ke beranda" class="pointer-events-auto w-10 h-10 bg-white rounded-xl flex items-center justify-center shadow-md active:scale-95 transition">
                <x-portal.icon name="arrow-left" weight="bold" class="text-lg" />
            </a>
            <h1 class="bg-white px-4 py-1.5 rounded-full shadow-md text-xs font-bold">{{ $heading }}</h1>
            <span class="w-10"></span>
        </header>

        <section class="relative h-[38vh] shrink-0 bg-slate-200" aria-label="Peta lokasi">
            <div id="map" class="w-full h-[calc(100%-0.75rem)] z-0"></div>
            <div class="absolute bottom-9 inset-x-4 max-w-md mx-auto z-[500] bg-white rounded-2xl p-3 shadow-lg flex items-center gap-3" role="status">
                <span id="location-icon" class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-slate-100 text-slate-500">
                    <x-portal.icon name="map-pin" weight="fill" class="text-lg" />
                </span>
                <span class="min-w-0">
                    <span id="location-title" class="block text-xs font-bold">Lokasi belum terdeteksi</span>
                    <span id="location-detail" class="block text-xs text-slate-500">
                        @forelse ($locations as $location)
                            {{ $location->name }} (radius {{ (int) $location->radius }} meter)@if (! $loop->last), @endif
                        @empty
                            Titik lokasi absensi aktif belum diatur
                        @endforelse
                    </span>
                </span>
            </div>
        </section>

        <section class="flex-1 min-h-0 relative bg-black overflow-hidden rounded-t-3xl -mt-3 z-10" aria-label="Kamera">
            <video id="webcam" autoplay playsinline muted class="hidden w-full h-full object-cover -scale-x-100"></video>
            <div id="face-frame" class="hidden absolute inset-0 pb-24 pointer-events-none items-center justify-center">
                <div class="h-[70%] aspect-[3/4] border-2 border-dashed border-white/60 rounded-[3rem]"></div>
            </div>

            <div id="camera-panel" class="absolute inset-0 pb-24 bg-slate-800 flex flex-col items-center justify-center text-white px-6 text-center">
                <x-portal.icon name="{{ $blockedMessage ? 'camera-slash' : 'camera' }}" weight="{{ $blockedMessage ? 'regular' : 'fill' }}" class="text-4xl text-slate-400 mb-3" />
                <p id="camera-message" class="text-sm max-w-xs">{{ $blockedMessage ?? 'Izinkan kamera dan lokasi (GPS) untuk melakukan presensi.' }}</p>
                @unless ($blockedMessage)
                    <button type="button" id="btn-start" class="mt-4 px-5 py-3 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 rounded-2xl text-sm font-semibold transition">Aktifkan Kamera &amp; GPS</button>
                @endunless
            </div>

            <form id="attendance-form" action="{{ route('portal.attendance.submit') }}" method="post" class="absolute bottom-6 inset-x-0 px-6 flex justify-center">
                @csrf
                <input type="hidden" name="type" value="{{ $type === 'masuk' ? 'in' : 'out' }}">
                <input type="hidden" name="image" id="image-input">
                <input type="hidden" name="latitude" id="lat-input">
                <input type="hidden" name="longitude" id="lon-input">
                @if ($blockedMessage)
                    <a href="{{ route('portal.dashboard') }}" class="w-full max-w-xs py-4 bg-white text-slate-800 font-bold rounded-2xl text-center">Kembali ke Beranda</a>
                @else
                    <button type="submit" id="btn-submit" disabled class="w-full max-w-xs py-4 {{ $type === 'masuk' ? 'bg-emerald-500 hover:bg-emerald-600' : 'bg-rose-500 hover:bg-rose-600' }} disabled:bg-slate-600 disabled:text-slate-300 active:scale-95 text-white font-bold rounded-2xl flex items-center justify-center gap-2 transition">
                        <x-portal.icon name="check-circle" weight="bold" class="text-xl" />
                        Konfirmasi {{ $heading }}
                    </button>
                @endif
            </form>
        </section>
    </main>

    <script>
        const locations = @json($mapLocations);
        const blocked = @json($blockedMessage !== null);
        const el = (id) => document.getElementById(id);
        const video = el('webcam');
        const start = locations[0] || { lat: -6.7320, lon: 108.5523 };
        const map = L.map('map', { zoomControl: false }).setView([start.lat, start.lon], 16);
        let userMarker = null;
        let insideRadius = false;
        let cameraActive = false;
        let watching = false;

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
        locations.forEach(function (location) {
            L.circle([location.lat, location.lon], { radius: location.radius, color: '#10b981', fillColor: '#10b981', fillOpacity: 0.2 }).addTo(map);
        });

        function showLocation(title, detail, state) {
            el('location-title').textContent = title;
            el('location-detail').textContent = detail;
            el('location-icon').className = 'w-9 h-9 rounded-xl flex items-center justify-center shrink-0 ' + {
                wait: 'bg-slate-100 text-slate-500',
                ok: 'bg-emerald-100 text-emerald-600',
                bad: 'bg-rose-100 text-rose-600',
            }[state];
        }

        function updateSubmit() {
            el('btn-submit').disabled = ! (insideRadius && cameraActive);
        }

        function onPosition(position) {
            const point = [position.coords.latitude, position.coords.longitude];
            el('lat-input').value = point[0];
            el('lon-input').value = point[1];

            if (userMarker) {
                userMarker.setLatLng(point);
            } else {
                userMarker = L.marker(point).addTo(map);
                map.setView(point, 17);
            }

            const nearest = locations
                .map((location) => ({ location, distance: map.distance(point, [location.lat, location.lon]) }))
                .sort((a, b) => (a.distance - a.location.radius) - (b.distance - b.location.radius))[0];

            insideRadius = nearest.distance <= nearest.location.radius;
            showLocation(
                insideRadius ? 'Dalam jangkauan sekolah' : 'Di luar jangkauan sekolah',
                Math.round(nearest.distance).toLocaleString('id-ID') + ' m dari ' + nearest.location.name + ' (radius ' + nearest.location.radius + ' m)',
                insideRadius ? 'ok' : 'bad',
            );
            updateSubmit();
        }

        function onPositionError(error) {
            if (userMarker) {
                return;
            }
            showLocation('Lokasi tidak terbaca', error.code === 1 ? 'Izinkan akses lokasi di pengaturan browser.' : 'Pastikan GPS aktif. Lokasi masih dicari.', 'bad');
        }

        function startGps() {
            if (! navigator.geolocation) {
                showLocation('Lokasi tidak terbaca', 'Browser ini tidak mendukung GPS.', 'bad');
                return;
            }
            if (watching) {
                navigator.geolocation.getCurrentPosition(onPosition, onPositionError, { maximumAge: 60000, timeout: 15000 });
                return;
            }
            watching = true;
            showLocation('Mencari lokasi Anda…', 'Tunggu sebentar.', 'wait');
            navigator.geolocation.getCurrentPosition(onPosition, function () {
                navigator.geolocation.getCurrentPosition(onPosition, onPositionError, { maximumAge: 60000, timeout: 15000 });
            }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 8000 });
            navigator.geolocation.watchPosition(onPosition, () => {}, { enableHighAccuracy: true, maximumAge: 30000, timeout: 60000 });
        }

        async function startCamera() {
            const button = el('btn-start');
            button.disabled = true;
            startGps();

            try {
                video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480, facingMode: 'user' }, audio: false });
                await video.play();
                cameraActive = true;
                video.classList.remove('hidden');
                el('face-frame').classList.replace('hidden', 'flex');
                el('camera-panel').classList.add('hidden');
                updateSubmit();
            } catch (error) {
                el('camera-message').textContent = {
                    NotAllowedError: 'Izin kamera ditolak. Izinkan akses kamera di pengaturan browser, lalu coba lagi.',
                    NotFoundError: 'Kamera tidak ditemukan di perangkat ini.',
                }[error.name] || 'Kamera tidak dapat dibuka. Tutup aplikasi lain yang memakai kamera, lalu coba lagi.';
                button.textContent = 'Coba Lagi';
                button.disabled = false;
            }
        }

        if (! blocked) {
            el('btn-start').addEventListener('click', startCamera);

            if (navigator.permissions) {
                Promise.all(['camera', 'geolocation'].map((name) => navigator.permissions.query({ name })))
                    .then((results) => results.every((result) => result.state === 'granted') && startCamera())
                    .catch(() => {});
            }

            el('attendance-form').addEventListener('submit', function () {
                const canvas = document.createElement('canvas');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                el('image-input').value = canvas.toDataURL('image/jpeg', 0.85);
                el('btn-submit').disabled = true;
            });
        }
    </script>
@endsection
