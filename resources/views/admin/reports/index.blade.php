@extends('admin.layout')

@section('title', 'E-Raport')
@section('subtitle', 'Daftar nilai dan raport siswa.')

@section('actions')
@endsection

@section('content')
    <section class="card">
        <form method="get" action="{{ route('admin.reports.index') }}" class="toolbar">
            <select name="class_id" aria-label="Kelas">
                <option value="">— Semua Kelas —</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId === $class->id)>
                        {{ $class->name }} ({{ $class->students_count }} siswa)
                    </option>
                @endforeach
            </select>

            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau NISN..." aria-label="Cari siswa">

            <button type="submit" class="btn primary">Filter</button>
        </form>
        <div style="margin-bottom: 1rem; display: flex; justify-content: flex-end; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            @include('admin.partials.export')
            <a class="btn sm primary" href="{{ route('admin.reports.matrix-index') }}">Input Nilai per Mapel</a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Siswa</th>
                        <th>NISN</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th class="actions-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td class="strong">{{ $student->full_name }}</td>
                            <td class="mono">{{ $student->nisn ?: '—' }}</td>
                            <td>{{ $student->schoolClass?->name ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $student->status === 'active' ? 'ok' : 'gray' }}">
                                    {{ $student->status }}
                                </span>
                            </td>
                            <td class="actions-col">
                                <a class="btn sm primary" href="{{ route('admin.reports.edit-student', $student) }}">Edit Nilai</a>
                                <a class="btn sm ghost" href="{{ route('admin.reports.show', $student) }}">Cetak Raport</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">Tidak ada siswa ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div style="margin-top: 1rem;">
                {{ $students->links('admin.partials.pagination') }}
            </div>
        @endif
    </section>
@endsection
