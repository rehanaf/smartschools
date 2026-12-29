@extends('portal.page')

@section('title', 'Rekapan')

@php
    $colors = ['hadir' => 'bg-emerald-600', 'terlambat' => 'bg-amber-600', 'izin' => 'bg-sky-600', 'libur' => 'bg-slate-400'];
    $labels = ['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin/Sakit', 'libur' => 'Libur'];
@endphp

@section('content')
    <div class="px-4 sm:px-6 py-5 space-y-4">
        <h2 class="text-sm font-bold px-1">Kalender Kehadiran</h2>

        <section class="bg-white rounded-3xl p-5 shadow-lg shadow-slate-200/70 border border-slate-100">
            <div class="flex items-center justify-between mb-4">
                <a href="{{ route('portal.rekap', ['bulan' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Bulan sebelumnya" class="w-9 h-9 rounded-full hover:bg-slate-100 text-slate-600 flex items-center justify-center transition active:scale-95">
                    <x-portal.icon name="caret-left" weight="bold" />
                </a>
                <span class="text-sm font-bold">{{ $month->translatedFormat('F Y') }}</span>
                @if ($isCurrentMonth)
                    <span class="w-9 h-9"></span>
                @else
                    <a href="{{ route('portal.rekap', ['bulan' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Bulan berikutnya" class="w-9 h-9 rounded-full hover:bg-slate-100 text-slate-600 flex items-center justify-center transition active:scale-95">
                        <x-portal.icon name="caret-right" weight="bold" />
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-7 gap-1 text-center">
                @foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $dayName)
                    <div class="text-xs font-semibold mb-1 {{ $loop->first ? 'text-rose-500' : 'text-slate-500' }}">{{ $dayName }}</div>
                @endforeach
                @for ($i = 0; $i < $month->dayOfWeek; $i++)
                    <div></div>
                @endfor
                @for ($day = 1; $day <= $month->daysInMonth; $day++)
                    @php
                        $date = $month->copy()->day($day);
                        $status = $statuses[$date->toDateString()] ?? null;
                    @endphp
                    <div @if ($status) title="{{ $labels[$status] }}" @endif class="py-2.5 rounded-xl text-xs leading-none {{ $status ? $colors[$status].' text-white font-semibold' : 'text-slate-700' }} {{ $date->isToday() ? 'ring-2 ring-indigo-600 ring-offset-1 font-bold' : '' }}">
                        {{ $day }}@if ($status)<span class="sr-only"> {{ $labels[$status] }}</span>@endif
                    </div>
                @endfor
            </div>

            <div class="flex flex-wrap justify-center gap-x-4 gap-y-2 mt-4 pt-3 border-t border-slate-100 text-xs text-slate-600">
                @foreach ($labels as $key => $label)
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-md {{ $colors[$key] }}"></span>{{ $label }}</span>
                @endforeach
            </div>
        </section>

        <section class="grid grid-cols-3 gap-3 text-center" aria-label="Rekap {{ $month->translatedFormat('F Y') }}">
            @foreach ([
                ['Hadir', ($totals['hadir'] ?? 0) + ($totals['terlambat'] ?? 0), 'text-emerald-600'],
                ['Terlambat', $totals['terlambat'] ?? 0, 'text-amber-600'],
                ['Izin/Sakit', $totals['izin'] ?? 0, 'text-sky-600'],
            ] as [$label, $value, $color])
                <div class="bg-white rounded-2xl py-3 border border-slate-100">
                    <span class="block text-xl font-bold {{ $color }}">{{ $value }}</span>
                    <span class="block text-xs text-slate-500">{{ $label }}</span>
                </div>
            @endforeach
        </section>
        <p class="text-xs text-slate-500 px-1">Hadir sudah termasuk yang terlambat. Tanggal tanpa warna berarti tidak ada catatan presensi.</p>
    </div>
@endsection
