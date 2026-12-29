@extends('portal.app')

@section('body')
    <div class="min-h-screen flex flex-col pb-24">
        <header class="bg-white border-b border-slate-100 sticky top-0 z-10">
            <div class="max-w-5xl mx-auto py-3.5 px-4 sm:px-6 flex items-center gap-3">
                <a href="{{ route('portal.dashboard') }}" aria-label="Kembali ke beranda" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center transition active:scale-95">
                    <x-portal.icon name="caret-left" weight="bold" class="text-xl" />
                </a>
                <h1 class="text-base font-bold">@yield('title')</h1>
                @if ($auth['role'] === 'wali' && ! empty($person['name']))
                    <span class="ml-auto min-w-0 truncate text-xs text-slate-500">{{ $person['name'] }}</span>
                @endif
            </div>
        </header>
        <main class="flex-1 w-full max-w-5xl mx-auto">
            @yield('content')
        </main>
    </div>
    @include('portal._nav')
@endsection
