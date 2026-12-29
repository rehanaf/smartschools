@php
    $tabs = [
        ['route' => 'admin.profile.edit', 'label' => 'Identitas', 'active' => request()->routeIs('admin.profile.edit')],
        ['route' => 'admin.profile.hours.index', 'label' => 'Jam Sekolah', 'active' => request()->routeIs('admin.profile.hours.*')],
        ['route' => 'admin.profile.locations.index', 'label' => 'Lokasi Absensi', 'active' => request()->routeIs('admin.profile.locations.*')],
        ['route' => 'admin.profile.holidays.index', 'label' => 'Hari Libur', 'active' => request()->routeIs('admin.profile.holidays.*')],
        ['route' => 'admin.profile.years.index', 'label' => 'Tahun Ajaran', 'active' => request()->routeIs('admin.profile.years.*')],
    ];
@endphp

<nav class="tabs" aria-label="Bagian profil sekolah">
    @foreach ($tabs as $tab)
        <a class="tab {{ $tab['active'] ? 'active' : '' }}" href="{{ route($tab['route']) }}">{{ $tab['label'] }}</a>
    @endforeach
</nav>
