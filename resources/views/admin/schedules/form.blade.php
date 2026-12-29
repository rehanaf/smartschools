@extends('admin.layout')

@section('title', $model->exists ? 'Ubah Jadwal' : 'Tambah Jadwal')
@section('subtitle', $model->exists ? 'Jadwal #'.$model->id : 'Jadwal mengajar baru')

@section('content')
    @if ($subjects->isEmpty())
        <div class="alert danger">
            Belum ada mata pelajaran. <a href="{{ route('admin.subjects.index') }}">Impor atau tambahkan mapel</a> terlebih dahulu.
        </div>
    @endif

    <section class="card form-card">
        <form method="post" action="{{ $action }}">
            @csrf
            @if (! in_array($method, ['GET', 'POST'], true))
                @method($method)
            @endif

            <div class="form-grid">
                <div class="field">
                    <label for="class_id">Kelas <span class="req">*</span></label>
                    <select id="class_id" name="class_id" required>
                        <option value="">— Pilih kelas —</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) old('class_id', $model->class_id) === (string) $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                    @error('class_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="subject_id">Mata pelajaran <span class="req">*</span></label>
                    <select id="subject_id" name="subject_id" required>
                        <option value="">— Pilih mapel —</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected((string) old('subject_id', $model->subject_id) === (string) $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                    @error('subject_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="employee_id">Guru</label>
                    <select id="employee_id" name="employee_id">
                        <option value="">— Belum diset —</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->pegawai_id }}" @selected((string) old('employee_id', $model->employee_id) === (string) $employee->pegawai_id)>{{ $employee->nama_lengkap }}</option>
                        @endforeach
                    </select>
                    @error('employee_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="academic_year_id">Tahun ajaran</label>
                    <select id="academic_year_id" name="academic_year_id">
                        <option value="">— Tidak ditentukan —</option>
                        @foreach ($years as $year)
                            <option value="{{ $year->id }}" @selected((string) old('academic_year_id', $model->academic_year_id) === (string) $year->id)>
                                {{ $year->name }} — {{ $year->semester }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="day">Hari <span class="req">*</span></label>
                    <select id="day" name="day" required>
                        @foreach ($days as $day)
                            <option value="{{ $day }}" @selected(old('day', $model->day) === $day)>{{ $day }}</option>
                        @endforeach
                    </select>
                    @error('day')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="room">Ruang</label>
                    <input id="room" name="room" type="text" value="{{ old('room', $model->room) }}" maxlength="50" placeholder="Contoh: R-12">
                </div>

                <div class="field">
                    <label for="start_time">Jam mulai <span class="req">*</span></label>
                    <input id="start_time" name="start_time" type="time" required
                           value="{{ old('start_time', $model->start_time ? substr((string) $model->start_time, 0, 5) : '') }}">
                    @error('start_time')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="end_time">Jam selesai <span class="req">*</span></label>
                    <input id="end_time" name="end_time" type="time" required
                           value="{{ old('end_time', $model->end_time ? substr((string) $model->end_time, 0, 5) : '') }}">
                    @error('end_time')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="field full">
                    <label for="note">Catatan</label>
                    <input id="note" name="note" type="text" value="{{ old('note', $model->note) }}" maxlength="150">
                </div>

                <div class="field">
                    <input type="hidden" name="is_active" value="0">
                    <label class="check">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $model->is_active ?? true))>
                        <span>Jadwal aktif</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn primary">Simpan</button>
                <a class="btn ghost" href="{{ $backUrl }}">Batal</a>

                @if (! empty($deleteUrl))
                    <span class="spacer"></span>
                    <button type="submit" form="delete-schedule" class="btn danger-ghost"
                            onclick="return confirm('Hapus jadwal ini?')">Hapus</button>
                @endif
            </div>
        </form>

        @if (! empty($deleteUrl))
            <form id="delete-schedule" method="post" action="{{ $deleteUrl }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </section>
@endsection
