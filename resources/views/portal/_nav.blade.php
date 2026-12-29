@php
    $canAttend = in_array($auth['role'], ['siswa', 'guru'], true);
    $items = [
        ['portal.dashboard', 'Beranda', 'house'],
        ['portal.riwayat', 'Riwayat', 'clock-counter-clockwise'],
        ['portal.rekap', 'Rekapan', 'calendar-dots'],
        ['portal.akun', 'Profil', null],
    ];
@endphp
<nav aria-label="Menu utama" class="fixed bottom-0 inset-x-0 bg-white z-20 rounded-t-3xl shadow-[0_-4px_20px_rgb(15_23_42/0.06)] pb-[env(safe-area-inset-bottom)]">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex justify-around items-center">
        @foreach ($items as [$routeName, $label, $icon])
            @php($active = request()->routeIs($routeName))
            <a href="{{ route($routeName) }}" @if ($active) aria-current="page" @endif class="flex flex-col items-center gap-0.5 w-16 transition {{ $active ? 'text-indigo-600' : 'text-slate-500 hover:text-indigo-600' }}">
                @if ($icon)
                    <x-portal.icon :name="$icon" :weight="$active ? 'fill' : 'regular'" class="text-xl" />
                @else
                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold text-[8px]">@include('portal._initials')</span>
                @endif
                <span class="text-[11px] font-medium">{{ $label }}</span>
            </a>
            @if ($loop->iteration === 2 && $canAttend)
                <a href="{{ route('portal.attendance.form') }}" class="relative -top-3 flex flex-col items-center w-16 text-indigo-600">
                    <span class="w-12 h-12 rounded-full bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white flex items-center justify-center transition">
                        <x-portal.icon name="camera" weight="fill" class="text-xl" />
                    </span>
                    <span class="text-[11px] font-semibold leading-none mt-1.5">Presensi</span>
                </a>
            @endif
        @endforeach
    </div>
</nav>
