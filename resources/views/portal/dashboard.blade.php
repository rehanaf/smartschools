@extends('portal.app')

@php
    $canAttend = in_array($auth['role'], ['siswa', 'guru'], true);
    $roleTitle = match ($auth['role']) {
        'wali' => 'Portal Wali Murid',
        'guru' => 'Portal Guru',
        default => 'Portal Siswa',
    };
    $people = $auth['role'] === 'guru'
        ? [['name' => $teacher['name'], 'detail' => $teacher['jabatan'] ?: 'Guru / Tenaga Pendidik', 'snapshot' => $snapshot]]
        : array_map(fn ($item) => [
            'name' => $item['student']['name'],
            'detail' => $item['student']['class'] ?: 'Tanpa kelas',
            'snapshot' => $item['snapshot'],
        ], $students);
    $menus = array_filter([
        ['portal.izin', 'Izin / Sakit', 'clipboard-text', 'bg-sky-500', true],
        ['portal.cbt', 'Ujian', 'exam', 'bg-rose-500', true],
        ['portal.nilai', 'Nilai', 'chart-bar', 'bg-indigo-500', $auth['role'] === 'siswa'],
        ['portal.pembayaran', 'Pembayaran', 'credit-card', 'bg-teal-500', $auth['role'] !== 'guru'],
        ['portal.pelanggaran', 'Pelanggaran', 'warning-circle', 'bg-orange-500', $auth['role'] !== 'guru'],
        ['portal.jurnal', 'Jadwal', 'book-open', 'bg-amber-500', $auth['role'] === 'guru'],
        ['portal.rekap', 'Rekap', 'calendar-check', 'bg-emerald-500', true],
    ], fn ($menu) => $menu[4]);
    $clock = fn ($time) => $time ? substr((string) $time, 0, 5) : null;
@endphp

@section('title', 'Beranda')

@section('body')
    <div class="min-h-screen flex flex-col pb-24">
        <header class="bg-white rounded-b-3xl px-4 sm:px-6 py-4 sticky top-0 z-20">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-3">
                <a href="{{ route('portal.akun') }}" class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 shrink-0 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold text-sm">@include('portal._initials')</span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold leading-tight truncate">{{ $auth['name'] }}</span>
                        <span class="block text-xs text-slate-500 leading-tight mt-0.5 truncate">{{ $roleTitle }}</span>
                    </span>
                </a>
                <form method="post" action="{{ route('portal.logout') }}">
                    @csrf
                    <button type="submit" aria-label="Keluar" class="w-9 h-9 rounded-full bg-slate-50 hover:bg-rose-50 text-slate-600 hover:text-rose-500 flex items-center justify-center transition">
                        <x-portal.icon name="sign-out" class="text-xl" />
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 pt-5 space-y-5">
            <section class="bg-white rounded-3xl p-5 shadow-lg shadow-slate-200/70 border border-slate-100 text-center">
                <p class="text-xs font-medium text-slate-500 mb-1">{{ now()->translatedFormat('l, j F Y') }}</p>
                <p id="live-clock" class="text-3xl font-bold tracking-wider tabular-nums mb-4">{{ now()->format('H:i:s') }}</p>

                <div class="grid grid-cols-2 gap-3">
                    <div class="py-2.5 px-4 bg-emerald-50 border border-emerald-100 rounded-2xl text-emerald-700">
                        <span class="block text-xs font-medium">Jam Masuk</span>
                        <span class="block text-sm font-bold mt-0.5">{{ $clock($hours?->check_in) ?? '—' }}</span>
                    </div>
                    <div class="py-2.5 px-4 bg-rose-50 border border-rose-100 rounded-2xl text-rose-700">
                        <span class="block text-xs font-medium">Jam Pulang</span>
                        <span class="block text-sm font-bold mt-0.5">{{ $clock($hours?->check_out) ?? '—' }}</span>
                    </div>
                </div>

                @if ($canAttend)
                    @php
                        $today = $people[0]['snapshot']['today'];
                    @endphp
                    <div class="grid grid-cols-2 gap-3 mt-3">
                        @foreach ([
                            ['masuk', 'Masuk', 'sign-in', $today?->absen_in, true, 'bg-emerald-500 hover:bg-emerald-600'],
                            ['pulang', 'Pulang', 'sign-out', $today?->absen_out, (bool) $today?->absen_in, 'bg-rose-500 hover:bg-rose-600'],
                        ] as [$type, $label, $icon, $time, $available, $color])
                            @if ($time)
                                <span class="py-3 px-4 bg-slate-100 text-slate-600 rounded-2xl flex items-center justify-center gap-2 text-sm font-semibold">
                                    <x-portal.icon name="check-circle" weight="fill" class="text-lg text-emerald-500" />{{ $label }} {{ $clock($time) }}
                                </span>
                            @elseif ($available)
                                <a href="{{ route('portal.attendance.form', ['tipe' => $type]) }}" class="py-3 px-4 {{ $color }} active:scale-[0.98] text-white rounded-2xl flex items-center justify-center gap-2 text-sm font-semibold transition">
                                    <x-portal.icon :name="$icon" weight="bold" class="text-lg" />{{ $label }}
                                </a>
                            @else
                                <span aria-disabled="true" class="py-3 px-4 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center gap-2 text-sm font-semibold">
                                    <x-portal.icon :name="$icon" weight="bold" class="text-lg" />{{ $label }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <nav aria-label="Menu layanan" class="grid grid-cols-4 gap-x-2 gap-y-4 py-1">
                @foreach ($menus as [$routeName, $label, $icon, $color])
                    <a href="{{ route($routeName) }}" class="flex flex-col items-center gap-1.5 group">
                        <span class="w-12 h-12 rounded-2xl {{ $color }} text-white flex items-center justify-center group-active:scale-95 transition">
                            <x-portal.icon :name="$icon" weight="fill" class="text-2xl" />
                        </span>
                        <span class="text-xs font-medium text-slate-600 text-center">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>

            @foreach ($people as $person)
                @php
                    $snap = $person['snapshot'];
                    $today = $snap['today'];
                @endphp
                <section class="space-y-3">
                    @if ($auth['role'] === 'wali')
                        <div class="bg-white rounded-3xl p-5 border border-slate-100">
                            <h2 class="text-sm font-bold">{{ $person['name'] }}</h2>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $person['detail'] }}</p>
                            <p class="text-sm mt-3">
                                @if ($today)
                                    Hari ini: masuk <strong>{{ $clock($today->absen_in) ?? '—' }}</strong>, pulang <strong>{{ $clock($today->absen_out) ?? '—' }}</strong>
                                @else
                                    Belum ada presensi hari ini.
                                @endif
                            </p>
                        </div>
                    @endif

                    <div class="grid grid-cols-3 gap-3 text-center">
                        @foreach ([
                            ['Hadir', $snap['month']['present_days'], 'text-emerald-600'],
                            ['Terlambat', $snap['month']['late_count'], 'text-amber-600'],
                            ['Izin/Sakit', $snap['month']['izin_days'], 'text-sky-600'],
                        ] as [$label, $value, $color])
                            <div class="bg-white rounded-2xl py-3 border border-slate-100">
                                <span class="block text-xl font-bold {{ $color }}">{{ $value }}</span>
                                <span class="block text-xs text-slate-500">{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="-mx-4 sm:mx-0 bg-white sm:rounded-3xl sm:border sm:border-slate-100 overflow-hidden">
                        <div class="flex items-center justify-between px-4 pt-4 pb-1">
                            <h2 class="text-sm font-bold">Riwayat Kehadiran Terbaru</h2>
                            <a href="{{ route('portal.riwayat') }}" class="text-xs font-semibold text-indigo-600">Lihat semua</a>
                        </div>
                        @include('portal._records', ['records' => $snap['recent']->take(5), 'type' => null])
                    </div>
                </section>
            @endforeach
        </main>
    </div>

    @include('portal._nav')

    <script>
        (function () {
            const clock = document.getElementById('live-clock');
            const offset = {{ now()->getTimestampMs() }} - Date.now();
            const format = new Intl.DateTimeFormat('en-GB', { timeStyle: 'medium', timeZone: @json(config('app.timezone')) });
            setInterval(function () {
                clock.textContent = format.format(Date.now() + offset);
            }, 1000);
        })();
    </script>
@endsection
