@extends('admin.layout')

@section('title', 'Jam Sekolah')
@section('subtitle', 'Jadwal masuk, batas terlambat, dan pulang untuk siswa, guru, dan tenaga kependidikan.')

@section('actions')
    <a class="btn" href="{{ route('admin.profile.edit') }}">← Profil Sekolah</a>
@endsection

@section('content')
    @include('admin.profile._tabs')

    <section class="card">
        <div class="card-head">
            <h2>Jam Berlaku</h2>
            <div class="toolbar">
                <span class="muted small">Dipakai untuk menghitung keterlambatan dan Alpha.</span>
                @include('admin.partials.export')
            </div>
        </div>

        <form method="post" action="{{ route('admin.profile.hours.update') }}">
            @csrf
            @method('PUT')

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Hari</th>
                            <th>Tipe</th>
                            <th>Masuk</th>
                            <th>Batas terlambat</th>
                            <th>Pulang</th>
                            <th>Aktif</th>
                            <th class="actions-col">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($hours as $hour)
                            <tr>
                                <td class="strong">{{ $hour->day }}</td>
                                <td><span class="badge {{ $hour->type === 'siswa' ? 'info' : 'gray' }}">{{ $hour->typeLabel() }}</span></td>
                                <td>
                                    <input type="hidden" name="hours[{{ $loop->index }}][id]" value="{{ $hour->id }}">
                                    <input class="time-input" type="time" name="hours[{{ $loop->index }}][check_in]"
                                           value="{{ $hour->check_in ? substr((string) $hour->check_in, 0, 5) : '' }}">
                                </td>
                                <td>
                                    <input class="time-input" type="time" name="hours[{{ $loop->index }}][late_after]"
                                           value="{{ $hour->late_after ? substr((string) $hour->late_after, 0, 5) : '' }}">
                                </td>
                                <td>
                                    <input class="time-input" type="time" name="hours[{{ $loop->index }}][check_out]"
                                           value="{{ $hour->check_out ? substr((string) $hour->check_out, 0, 5) : '' }}">
                                </td>
                                <td>
                                    <input type="hidden" name="hours[{{ $loop->index }}][is_active]" value="0">
                                    <input type="checkbox" name="hours[{{ $loop->index }}][is_active]" value="1" @checked($hour->is_active)>
                                </td>
                                <td class="actions-col">
                                    <button type="submit" form="del-hour-{{ $hour->id }}" class="link danger-link"
                                            onclick="return confirm('Hapus jam {{ $hour->day }} — {{ $hour->typeLabel() }}?')">Hapus</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="empty" colspan="7">Belum ada jam sekolah. Tambahkan melalui formulir di bawah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($hours->isNotEmpty())
                <div class="form-actions">
                    <button type="submit" class="btn primary">Simpan Semua</button>
                    <span class="muted small">Kosongkan kolom bila jam tersebut tidak dipakai.</span>
                </div>
            @endif
        </form>

        @foreach ($hours as $hour)
            <form id="del-hour-{{ $hour->id }}" method="post" action="{{ route('admin.profile.hours.destroy', $hour) }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Tambah Jam</h2>
        </div>

        <form method="post" action="{{ route('admin.profile.hours.store') }}" class="toolbar">
            @csrf

            <select name="day" required aria-label="Hari">
                @foreach ($days as $day)
                    <option value="{{ $day }}" @selected(old('day') === $day)>{{ $day }}</option>
                @endforeach
            </select>

            <select name="type" required aria-label="Tipe">
                @foreach (\App\Models\SchoolHour::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', 'siswa') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <label class="inline-label">Masuk
                <input class="time-input" type="time" name="check_in" value="{{ old('check_in') }}">
            </label>
            <label class="inline-label">Terlambat
                <input class="time-input" type="time" name="late_after" value="{{ old('late_after') }}">
            </label>
            <label class="inline-label">Pulang
                <input class="time-input" type="time" name="check_out" value="{{ old('check_out') }}">
            </label>

            <input type="hidden" name="is_active" value="0">
            <label class="check">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                <span>Aktif</span>
            </label>

            <button type="submit" class="btn primary">Tambah</button>
        </form>
    </section>
@endsection
