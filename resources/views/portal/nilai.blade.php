@extends('portal.page')

@section('title', 'Nilai')

@php($number = fn (?float $score) => $score === null ? '—' : rtrim(rtrim(number_format($score, 1, ',', '.'), '0'), ','))

@section('content')
    @forelse ($terms as $term => $subjects)
        <section class="mb-4">
            <h2 class="px-4 sm:px-6 pt-5 pb-2 text-sm font-bold">{{ $term }}</h2>
            <ul class="bg-white divide-y divide-slate-100 border-y border-slate-100">
                @foreach ($subjects as $row)
                    <li class="px-4 sm:px-6 py-3.5 flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-indigo-500 text-white flex items-center justify-center shrink-0">
                            <x-portal.icon name="book-open" weight="fill" class="text-lg" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold">{{ $row['subject'] }}</p>
                            <p class="text-xs text-slate-500 mt-0.5 flex flex-wrap gap-x-3">
                                @foreach (\App\Models\Grade::COMPONENTS as $type => $component)
                                    <span>{{ $component['label'] }} <strong class="text-slate-700">{{ $number($row['scores'][$type] ?? null) }}</strong></span>
                                @endforeach
                            </p>
                        </div>
                        <p class="shrink-0 text-right">
                            <span class="block text-lg font-bold leading-tight tabular-nums">{{ $number($row['final']) }}</span>
                            <span class="block text-xs text-slate-500">Predikat {{ $row['letter'] ?? '—' }}</span>
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>
        @if ($loop->last)
            <p class="px-4 sm:px-6 text-xs text-slate-500">Angka besar adalah rata-rata dari komponen yang sudah dinilai.</p>
        @endif
    @empty
        <p class="bg-white border-b border-slate-100 px-4 py-10 text-center text-sm text-slate-500">Belum ada nilai yang diinput sekolah.</p>
    @endforelse
@endsection
