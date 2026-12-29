@extends('admin.layout')

@section('title', 'Nilai per Siswa')
@section('subtitle', 'Pilih siswa untuk melihat dan mengedit nilai seluruh mata pelajaran.')

@section('actions')
    <a class="btn" href="{{ route('admin.reports.index') }}">← Kembali ke E-Raport Kelas</a>
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <h2>Pilih Siswa</h2>
        </div>

        <form method="get" action="{{ route('admin.reports.student-index') }}" class="toolbar">
            <select name="class_id" aria-label="Kelas">
                <option value="">— Semua Kelas —</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId === $class->id)>
                        {{ $class->name }} ({{ $class->students_count }} siswa)
                    </option>
                @endforeach
            </select>

            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau NISN..." aria-label="Cari siswa">

            <button type="submit" class="btn primary">Cari &amp; Filter</button>
        </form>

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
                                <a class="btn sm ghost" href="{{ route('admin.reports.show', $student) }}">Raport</a>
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
