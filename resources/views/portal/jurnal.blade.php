@extends('portal.page')

@section('title', 'Jadwal Mengajar')

@php
    $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $today = $days[now()->dayOfWeekIso - 1];
@endphp

@section('content')
    @if ($schedules->isEmpty())
        <p class="bg-white border-b border-slate-100 px-4 py-10 text-center text-sm text-slate-500">Belum ada jadwal mengajar untuk akun ini.</p>
    @endif

    @foreach ($days as $day)
        @continue(! $schedules->has($day))
        <section class="mb-2">
            <h2 class="px-4 sm:px-6 pt-5 pb-2 text-sm font-bold flex items-center gap-2">
                {{ $day }}
                @if ($day === $today)
                    <span class="px-2 py-0.5 rounded-full bg-indigo-600 text-white text-xs font-semibold">Hari ini</span>
                @endif
            </h2>
            <ul class="bg-white divide-y divide-slate-100 border-y border-slate-100">
                @foreach ($schedules[$day] as $schedule)
                    <li class="px-4 sm:px-6 py-3.5 flex items-center gap-4">
                        <span class="w-24 shrink-0 text-sm font-semibold tabular-nums text-indigo-600">{{ $schedule->timeRange() }}</span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold">{{ $schedule->subject?->name ?? 'Mata pelajaran tidak dikenal' }}</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Kelas {{ $schedule->schoolClass?->name ?? '—' }}@if ($schedule->room) · Ruang {{ $schedule->room }}@endif</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
@endsection
