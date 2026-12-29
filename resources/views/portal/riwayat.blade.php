@extends('portal.page')

@section('title', 'Riwayat')

@php
    $type = $filters['jenis'] ?? null;
    $field = 'min-w-0 w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700';
@endphp

@section('content')
    <form method="get" action="{{ route('portal.riwayat') }}" id="history-filter" class="bg-white border-b border-slate-100 px-3 sm:px-6 py-2 space-y-2">
        <div class="flex gap-1">
            @foreach (['' => 'Semua', 'masuk' => 'Masuk', 'pulang' => 'Pulang'] as $key => $label)
                @php($selected = (string) $type === (string) $key)
                <a href="{{ route('portal.riwayat', array_filter([...$filters, 'jenis' => $key])) }}" @if ($selected) aria-current="true" @endif
                   class="flex-1 py-2 rounded-xl text-xs font-semibold text-center transition {{ $selected ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:bg-slate-100' }}">{{ $label }}</a>
            @endforeach
        </div>
        @if ($type)
            <input type="hidden" name="jenis" value="{{ $type }}">
        @endif
        <div class="flex items-center gap-2">
            <select name="mode" id="history-mode" aria-label="Jenis filter" class="w-28 shrink-0 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700">
                @foreach (['tanggal' => 'Tanggal', 'bulan' => 'Bulan', 'periode' => 'Periode'] as $key => $label)
                    <option value="{{ $key }}" @selected($filters['mode'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex-1 min-w-0">
                <div data-mode="tanggal" @class(['hidden' => $filters['mode'] !== 'tanggal'])>
                    <input name="tanggal" type="date" value="{{ $filters['tanggal'] ?? '' }}" aria-label="Tanggal" class="{{ $field }}">
                </div>
                <div data-mode="bulan" @class(['hidden' => $filters['mode'] !== 'bulan'])>
                    <select name="bulan" aria-label="Bulan" class="{{ $field }}">
                        <option value="">Semua bulan</option>
                        @for ($i = 0; $i < 12; $i++)
                            @php($option = now()->startOfMonth()->subMonths($i))
                            <option value="{{ $option->format('Y-m') }}" @selected(($filters['bulan'] ?? '') === $option->format('Y-m'))>{{ $option->translatedFormat('F Y') }}</option>
                        @endfor
                    </select>
                </div>
                <div data-mode="periode" @class(['flex items-center gap-1', 'hidden' => $filters['mode'] !== 'periode'])>
                    <input name="dari" type="date" value="{{ $filters['dari'] ?? '' }}" aria-label="Dari tanggal" class="{{ $field }}">
                    <span class="text-xs text-slate-400">–</span>
                    <input name="sampai" type="date" value="{{ $filters['sampai'] ?? '' }}" aria-label="Sampai tanggal" class="{{ $field }}">
                </div>
            </div>
            <a href="{{ route('portal.riwayat') }}" class="shrink-0 px-1 py-2 text-xs font-semibold text-indigo-600">Reset</a>
        </div>
        <noscript><button type="submit" class="text-xs font-semibold text-indigo-600">Terapkan</button></noscript>
    </form>

    <div class="bg-white">
        @include('portal._records', ['records' => $records, 'type' => $type])
    </div>

    @include('portal._pager')

    <script>
        (function () {
            const form = document.getElementById('history-filter');
            form.addEventListener('change', function (event) {
                if (event.target.name !== 'mode') {
                    form.submit();
                    return;
                }
                form.querySelectorAll('[data-mode]').forEach(function (group) {
                    group.classList.toggle('hidden', group.dataset.mode !== event.target.value);
                });
            });
        })();
    </script>
@endsection
