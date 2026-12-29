@extends('portal.page')

@section('title', 'Ujian')

@section('content')
    <section class="mx-4 sm:mx-6 mt-5 bg-white rounded-3xl p-6 shadow-lg shadow-slate-200/70 border border-slate-100 flex flex-col items-center text-center">
        <span class="w-16 h-16 rounded-2xl bg-rose-500 text-white flex items-center justify-center">
            <x-portal.icon name="exam" weight="fill" class="text-4xl" />
        </span>
        <h2 class="mt-4 text-lg font-bold">CBT {{ $schoolName }}</h2>
        <p class="mt-1 text-sm text-slate-500 max-w-sm">Ujian dikerjakan di situs CBT sekolah. Masuk di sana dengan akun CBT Anda.</p>
        <a href="{{ route('cbt.index') }}" target="_blank" rel="noopener" class="mt-5 w-full max-w-xs py-3.5 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-sm font-semibold rounded-2xl transition">Buka CBT</a>
    </section>
@endsection
