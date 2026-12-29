@php
    $events = [];
    foreach ($records as $record) {
        $date = \Illuminate\Support\Carbon::parse($record->tanggal)->translatedFormat('l, j F Y');
        if ($record->absen_out && $type !== 'masuk') {
            $events[] = ['Presensi Pulang', $date, $record->absen_out, $record->status_pulang, 'sign-out', 'bg-rose-500', $record->status_pulang === 'Pulang Cepat'];
        }
        if ($record->absen_in && $type !== 'pulang') {
            $events[] = ['Presensi Masuk', $date, $record->absen_in, $record->status_masuk, 'sign-in', 'bg-emerald-500', in_array($record->status_masuk, ['Terlambat', 'Telat'], true)];
        }
    }
@endphp
<ul class="divide-y divide-slate-100">
    @forelse ($events as [$title, $date, $time, $status, $icon, $color, $warning])
        <li class="px-4 py-3.5 flex items-center justify-between gap-3">
            <span class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-2xl {{ $color }} text-white flex items-center justify-center shrink-0">
                    <x-portal.icon :name="$icon" weight="bold" class="text-lg" />
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold">{{ $title }}</span>
                    <span class="block text-xs text-slate-500 mt-0.5">{{ $date }}</span>
                </span>
            </span>
            <span class="text-right shrink-0">
                <span class="block text-sm font-bold tabular-nums">{{ substr((string) $time, 0, 5) }}</span>
                @if ($status)
                    <span class="block text-xs mt-0.5 {{ $warning ? 'text-amber-600' : 'text-slate-500' }}">{{ $status }}</span>
                @endif
            </span>
        </li>
    @empty
        <li class="px-4 py-10 text-center text-sm text-slate-500">Belum ada presensi yang tercatat.</li>
    @endforelse
</ul>
