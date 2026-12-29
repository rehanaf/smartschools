@extends('portal.page')

@section('title', 'Profil')

@php
    $rows = array_filter([
        [$auth['role'] === 'guru' ? 'NIP' : 'NISN', $auth['role'] === 'wali' ? null : $auth['identifier'], 'identification-card', 'bg-indigo-500'],
        ['Kelas', $auth['role'] === 'siswa' ? ($person['class'] ?? null) : null, 'chalkboard-teacher', 'bg-amber-500'],
        ['Jabatan', $auth['role'] === 'guru' ? ($person['jabatan'] ?? null) : null, 'briefcase', 'bg-amber-500'],
        ['Email', $auth['role'] === 'wali' ? $auth['identifier'] : ($person['email'] ?? null), 'envelope', 'bg-sky-500'],
        ['Anak', $auth['role'] === 'wali' && $person ? $person['name'].($person['class'] ? ' ('.$person['class'].')' : '') : null, 'users', 'bg-teal-500'],
    ], fn ($row) => filled($row[1]));
@endphp

@section('content')
    <section class="bg-white px-4 py-6 flex flex-col items-center text-center">
        <span aria-hidden="true" class="w-24 h-24 rounded-full bg-indigo-600 text-white flex items-center justify-center text-3xl font-bold ring-4 ring-indigo-100">@include('portal._initials')</span>
        <h2 class="mt-4 text-lg font-bold">{{ $auth['name'] }}</h2>
        <p class="text-sm text-slate-500 mt-1">{{ match ($auth['role']) { 'wali' => 'Wali Murid', 'guru' => 'Guru / Pegawai', default => 'Siswa' } }}</p>
    </section>

    <dl class="mt-3 divide-y divide-slate-100 border-y border-slate-100 bg-white">
        @foreach ($rows as [$label, $value, $icon, $color])
            <div class="px-4 sm:px-6 py-3.5 flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl {{ $color }} text-white flex items-center justify-center shrink-0">
                    <x-portal.icon :name="$icon" weight="bold" class="text-lg" />
                </span>
                <div class="min-w-0">
                    <dt class="text-xs text-slate-500">{{ $label }}</dt>
                    <dd class="text-sm font-semibold break-words mt-0.5">{{ $value }}</dd>
                </div>
            </div>
        @endforeach
    </dl>

    <form method="post" action="{{ route('portal.logout') }}" class="mt-3 border-y border-slate-100 bg-white">
        @csrf
        <button type="submit" class="w-full text-left px-4 sm:px-6 py-3.5 hover:bg-slate-50 flex items-center gap-3 transition">
            <span class="w-10 h-10 rounded-2xl bg-rose-500 text-white flex items-center justify-center shrink-0">
                <x-portal.icon name="sign-out" weight="bold" class="text-lg" />
            </span>
            <span class="text-sm font-semibold">Keluar</span>
        </button>
    </form>

    <p class="text-center text-xs text-slate-500 px-6 py-5">Data salah atau ingin ganti password? Hubungi admin sekolah.</p>
@endsection
