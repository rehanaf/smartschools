<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    use ExportsTables;

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $sort = $request->query('sort', 'full_name');
        if (! in_array($sort, ['full_name', 'nisn', 'status', 'created_at'], true)) {
            $sort = 'full_name';
        }
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $rows = $this->filteredQuery($request)->orderBy($sort, $dir)->paginate(25)->withQueryString();

        $columns = $this->tableColumns();

        return view('admin.crud.index', [
            'title' => 'Data Siswa',
            'subtitle' => 'Salinan master data dari Digisensi. Perubahan di sini tidak mengubah Digisensi.',
            'columns' => $columns,
            'rows' => $rows,
            'search' => $search,
            'searchPlaceholder' => 'Cari nama, NISN, NIS, atau email…',
            'filters' => [
                [
                    'name' => 'kelas',
                    'label' => 'Semua kelas',
                    'selected' => (string) $request->query('kelas', ''),
                    'options' => SchoolClass::orderBy('name')->pluck('name', 'id')->all(),
                ],
                [
                    'name' => 'status',
                    'label' => 'Semua status',
                    'selected' => (string) $request->query('status', ''),
                    'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'],
                ],
            ],
            'sort' => $sort,
            'dir' => $dir,
            'exportRoute' => 'admin.students.export',
            'editUrl' => fn (Student $s) => route('admin.students.edit', $s),
            'createUrl' => route('admin.students.create'),
        ]);
    }

    public function export(Request $request)
    {
        $sort = $request->query('sort', 'full_name');
        if (! in_array($sort, ['full_name', 'nisn', 'status', 'created_at'], true)) {
            $sort = 'full_name';
        }
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $students = $this->filteredQuery($request)->orderBy($sort, $dir)->get();
        $columns = $this->tableColumns();

        return $this->exportTable(
            $request,
            'Data Siswa',
            $this->exportHeaders($columns),
            $this->exportRows($columns, $students),
            [
                $request->filled('q') ? 'Cari: '.$request->query('q') : null,
                $request->filled('kelas') ? 'Kelas: '.(SchoolClass::find($request->query('kelas'))?->name ?? $request->query('kelas')) : null,
                $request->filled('status') ? 'Status: '.$request->query('status') : null,
            ],
            'data-siswa'
        );
    }

    private function filteredQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $query = Student::with('schoolClass');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('full_name', 'like', $like)
                    ->orWhere('nisn', 'like', $like)
                    ->orWhere('nis', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        if ($class = $request->query('kelas')) {
            $query->where('class_id', $class);
        }

        if (in_array($status = $request->query('status'), ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        return $query;
    }

    private function tableColumns(): array
    {
        return [
            ['label' => 'NISN', 'value' => fn (Student $s) => $s->nisn ?: '—', 'class' => 'mono'],
            ['label' => 'Nama', 'value' => fn (Student $s) => $s->full_name, 'class' => 'strong'],
            ['label' => 'Kelas', 'value' => fn (Student $s) => $s->schoolClass?->name ?? 'Belum ada'],
            ['label' => 'L/P', 'value' => fn (Student $s) => match ($s->gender) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => '—',
            }],
            ['label' => 'Status', 'badge' => fn (Student $s) => [
                'label' => $s->status === 'active' ? 'Aktif' : 'Nonaktif',
                'tone' => $s->status === 'active' ? 'ok' : 'gray',
            ]],
            ['label' => 'Telepon', 'value' => fn (Student $s) => $s->phone ?: '—', 'class' => 'mono'],
            ['label' => 'Email', 'value' => fn (Student $s) => $s->email ?: '—', 'class' => 'tiny'],
        ];
    }

    public function create()
    {
        return $this->form(new Student(['status' => 'active']));
    }

    public function store(Request $request)
    {
        Student::create($this->validated($request));

        return redirect()->route('admin.students.index')->with('status', 'Siswa berhasil ditambahkan.');
    }

    public function edit(Student $student)
    {
        return $this->form($student);
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()->route('admin.students.index')->with('status', 'Data siswa dihapus.');
    }

    private function form(Student $model)
    {
        return view('admin.crud.form', [
            'title' => $model->exists ? 'Ubah Data Siswa' : 'Tambah Data Siswa',
            'subtitle' => $model->exists ? $model->full_name : 'Siswa baru',
            'model' => $model,
            'action' => $model->exists ? route('admin.students.update', $model) : route('admin.students.store'),
            'method' => $model->exists ? 'PUT' : 'POST',
            'backUrl' => route('admin.students.index'),
            'deleteUrl' => $model->exists ? route('admin.students.destroy', $model) : null,
            'fields' => [
                ['name' => 'nisn', 'label' => 'NISN', 'type' => 'text', 'maxlength' => 20],
                ['name' => 'nis', 'label' => 'NIS', 'type' => 'text', 'maxlength' => 20],
                ['name' => 'full_name', 'label' => 'Nama lengkap', 'type' => 'text', 'required' => true, 'maxlength' => 150],
                ['name' => 'gender', 'label' => 'Jenis kelamin', 'type' => 'select', 'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan']],
                ['name' => 'birth_date', 'label' => 'Tanggal lahir', 'type' => 'date', 'help' => 'Nilai tanggal dari sinkronisasi mungkin kosong.'],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
                ['name' => 'phone', 'label' => 'Telepon / WhatsApp', 'type' => 'tel', 'help' => 'Dipakai untuk notifikasi.'],
                [
                    'name' => 'class_id',
                    'label' => 'Kelas',
                    'type' => 'select',
                    'options' => SchoolClass::orderBy('name')->pluck('name', 'id')->all(),
                ],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true, 'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif']],
            ],
        ]);
    }

    public function update(Request $request, Student $student)
    {
        $student->update($this->validated($request));

        return redirect()
            ->route('admin.students.edit', $student)
            ->with('status', 'Data siswa berhasil disimpan.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nisn' => ['nullable', 'string', 'max:20'],
            'nis' => ['nullable', 'string', 'max:20'],
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'birth_date' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }
}
