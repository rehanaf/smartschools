@extends('portal.page')

@section('title', 'Izin / Sakit')

@php
    $statuses = [
        'Y' => ['Disetujui', 'bg-emerald-50 text-emerald-700'],
        'N' => ['Ditolak', 'bg-rose-50 text-rose-700'],
        'PENDING' => ['Menunggu', 'bg-amber-50 text-amber-700'],
    ];
@endphp

@section('content')
    <div class="px-4 sm:px-6 py-4">
        <a href="{{ route('portal.izin.create') }}" class="block w-full sm:w-auto sm:inline-block sm:px-8 py-3.5 text-center bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-sm font-semibold rounded-2xl transition">Ajukan Izin / Sakit</a>
    </div>
    <ul class="bg-white divide-y divide-slate-100 border-y border-slate-100">
        @forelse ($permissions as $permission)
            @php
                $start = \Illuminate\Support\Carbon::parse($permission->tanggal);
                $end = \Illuminate\Support\Carbon::parse($permission->tanggal_selesai ?: $permission->tanggal);
                [$label, $color] = $statuses[$permission->status] ?? $statuses['PENDING'];
            @endphp
            <li class="px-4 sm:px-6 py-3.5 flex items-start gap-3">
                <span class="w-10 h-10 rounded-2xl {{ $permission->alasan === 'Sakit' ? 'bg-rose-500' : 'bg-sky-500' }} text-white flex items-center justify-center shrink-0">
                    <x-portal.icon name="clipboard-text" weight="fill" class="text-lg" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold">{{ $permission->alasan ?: 'Izin' }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $start->translatedFormat('j F Y') }}@if ($end->gt($start)) – {{ $end->translatedFormat('j F Y') }}@endif</p>
                    @if ($permission->keterangan)
                        <p class="text-sm text-slate-600 mt-1 break-words">{{ $permission->keterangan }}</p>
                    @endif
                </div>
                <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-semibold {{ $color }}">{{ $label }}</span>
            </li>
        @empty
            <li class="px-4 py-10 text-center text-sm text-slate-500">Belum ada izin atau sakit yang tercatat.</li>
        @endforelse
    </ul>
    @include('portal._pager', ['records' => $permissions])
@endsection
