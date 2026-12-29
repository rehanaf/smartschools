<main class="min-h-screen flex flex-col justify-center items-center px-6 py-10">
    <div class="w-full max-w-md bg-white p-8 rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100">
        <div class="mb-6 text-center">
            <div class="w-16 h-16 mx-auto flex items-center justify-center mb-4">
                @if ($logoUrl = \App\Models\SchoolProfile::faviconUrl())
                    <img src="{{ $logoUrl }}" alt="Logo {{ $schoolName }}" class="max-w-full max-h-full object-contain">
                @else
                    <span class="w-16 h-16 bg-indigo-600 rounded-2xl flex items-center justify-center shadow-lg shadow-indigo-200 text-white">
                        <x-portal.icon name="fingerprint" weight="fill" class="text-4xl" />
                    </span>
                @endif
            </div>
            <h1 class="text-2xl font-bold">{{ $heading }}</h1>
            <p class="text-slate-500 text-sm mt-1">{{ $schoolName }}</p>
        </div>

        @if ($showTabs)
            <div class="grid grid-cols-3 gap-1 p-1 mb-5 bg-slate-100 rounded-2xl">
                @foreach (['siswa' => 'Siswa', 'wali' => 'Wali Murid', 'guru' => 'Guru'] as $key => $label)
                    <a href="{{ route('portal.login', ['role' => $key]) }}" @if ($role === $key) aria-current="page" @endif
                       class="py-2 rounded-xl text-xs font-semibold text-center transition {{ $role === $key ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">{{ $label }}</a>
                @endforeach
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-4 px-4 py-3 bg-rose-50 border border-rose-100 rounded-2xl text-sm text-rose-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="post" action="{{ $action }}" class="space-y-4">
            @csrf
            @if ($showTabs)
                <input type="hidden" name="role" value="{{ $role }}">
            @endif

            <div>
                <label for="identifier" class="block text-xs font-semibold text-slate-600 mb-2">
                    {{ match ($role) { 'wali' => 'Email wali murid', 'guru' => 'NIP (Nomor Induk Pegawai)', default => 'NISN' } }}
                </label>
                <div class="relative">
                    <x-portal.icon name="user" class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg" />
                    <input id="identifier" name="identifier" type="{{ $role === 'wali' ? 'email' : 'text' }}" value="{{ old('identifier') }}"
                           inputmode="{{ match ($role) { 'siswa' => 'numeric', 'wali' => 'email', default => 'text' } }}"
                           autocomplete="username" required autofocus
                           class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-base focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-600 mb-2">Password</label>
                <div class="relative">
                    <x-portal.icon name="lock" class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg" />
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-base focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>
            </div>

            <button type="submit" class="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white font-semibold rounded-2xl shadow-lg shadow-indigo-200 transition mt-2">Masuk</button>
        </form>

        <p class="mt-5 text-center text-xs text-slate-500">Lupa password? Hubungi admin sekolah.</p>
    </div>
</main>
