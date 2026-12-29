@extends('portal.page')

@section('title', 'Pelanggaran')

@section('content')
    <section class="bg-white px-4 py-6 text-center border-b border-slate-100">
        <p class="text-4xl font-bold tabular-nums {{ $totalPoints > 0 ? 'text-orange-600' : 'text-emerald-600' }}">{{ $totalPoints }}</p>
        <p class="text-sm text-slate-500 mt-1">Total poin dari {{ $violationCount }} pelanggaran</p>
    </section>

    <ul class="mt-3 bg-white divide-y divide-slate-100 border-y border-slate-100">
        @forelse ($violations as $violation)
            <li class="px-4 sm:px-6 py-3.5 flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-orange-500 text-white flex items-center justify-center shrink-0">
                    <x-portal.icon name="warning-circle" weight="fill" class="text-lg" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold break-words">{{ $violation->violation_types ?: ($violation->violationType?->violation_types ?? 'Pelanggaran') }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $violation->tanggal?->translatedFormat('j F Y') }}</p>
                </div>
                <p class="shrink-0 text-sm font-bold tabular-nums text-orange-600">{{ (int) $violation->bobot }} poin</p>
            </li>
        @empty
            <li class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada pelanggaran yang tercatat.</li>
        @endforelse
    </ul>
    @include('portal._pager', ['records' => $violations])
@endsection
