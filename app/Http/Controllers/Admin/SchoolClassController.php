<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolClassController extends Controller
{
    use ExportsTables;

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $rows = $this->filteredQuery($request)->orderBy('name')->paginate(25)->withQueryString();
        $columns = $this->tableColumns();

        return view('admin.crud.index', [
            'title' => 'Data Kelas',
            'subtitle' => 'Kelas dan wali kelas yang tersinkron dari Digisensi.',
            'columns' => $columns,
            'rows' => $rows,
            'search' => $search,
            'searchPlaceholder' => 'Cari nama atau kode kelas…',
            'filters' => [
                [
                    'name' => 'level',
                    'label' => 'Semua tingkat',
                    'selected' => (string) $request->query('level', ''),
                    'options' => SchoolClass::query()->whereNotNull('level')->distinct()->orderBy('level')->pluck('level', 'level')->all(),
                ],
            ],
            'sort' => 'name',
            'dir' => 'asc',
            'exportRoute' => 'admin.classes.export',
            'editUrl' => fn (SchoolClass $c) => route('admin.classes.edit', $c),
            'createUrl' => route('admin.classes.create'),
        ]);
    }

    public function export(Request $request)
    {
        $classes = $this->filteredQuery($request)->orderBy('name')->get();
        $columns = $this->tableColumns();

        return $this->exportTable(
            $request,
            'Data Kelas',
            $this->exportHeaders($columns),
            $this->exportRows($columns, $classes),
            [
                $request->filled('q') ? 'Cari: '.$request->query('q') : null,
                $request->filled('level') ? 'Tingkat: '.$request->query('level') : null,
            ],
            'data-kelas'
        );
    }

    private function filteredQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $query = SchoolClass::with('homeroomEmployee')->withCount('students');

        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'));
        }

        if ($level = $request->query('level')) {
            $query->where('level', $level);
        }

        return $query;
    }

    private function tableColumns(): array
    {
        return [
            ['label' => 'Kelas', 'value' => fn (SchoolClass $c) => $c->name, 'class' => 'strong'],
            ['label' => 'Tingkat', 'value' => fn (SchoolClass $c) => $c->level ?: '—'],
            ['label' => 'Kode', 'value' => fn (SchoolClass $c) => $c->code ?: '—', 'class' => 'mono'],
            ['label' => 'Wali kelas', 'value' => fn (SchoolClass $c) => $c->homeroomEmployee?->nama_lengkap ?? '—'],
            ['label' => 'Siswa', 'value' => fn (SchoolClass $c) => (string) $c->students_count, 'class' => 'num'],
            ['label' => 'Status', 'badge' => fn (SchoolClass $c) => [
                'label' => $c->is_active ? 'Aktif' : 'Nonaktif',
                'tone' => $c->is_active ? 'ok' : 'gray',
            ]],
        ];
    }

    public function create()
    {
        return $this->form(new SchoolClass(['is_active' => true]));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        SchoolClass::create($data);

        return redirect()->route('admin.classes.index')->with('status', 'Kelas berhasil ditambahkan.');
    }

    public function edit(SchoolClass $schoolClass)
    {
        return $this->form($schoolClass);
    }

    public function update(Request $request, SchoolClass $schoolClass)
    {
        $schoolClass->update($this->validated($request, $schoolClass));

        return redirect()->route('admin.classes.index')->with('status', 'Kelas berhasil disimpan.');
    }

    public function destroy(SchoolClass $schoolClass)
    {
        if ($schoolClass->students()->exists()) {
            return back()->with('error', 'Kelas masih memiliki siswa. Pindahkan siswa terlebih dahulu.');
        }

        $schoolClass->delete();

        return back()->with('status', 'Kelas dihapus.');
    }

    private function form(SchoolClass $model)
    {
        return view('admin.crud.form', [
            'title' => $model->exists ? 'Ubah Kelas' : 'Tambah Kelas',
            'subtitle' => $model->exists ? $model->name : 'Kelas baru',
            'model' => $model,
            'action' => $model->exists ? route('admin.classes.update', $model) : route('admin.classes.store'),
            'method' => $model->exists ? 'PUT' : 'POST',
            'backUrl' => route('admin.classes.index'),
            'deleteUrl' => $model->exists ? route('admin.classes.destroy', $model) : null,
            'fields' => [
                ['name' => 'name', 'label' => 'Nama kelas', 'type' => 'text', 'required' => true, 'maxlength' => 50, 'placeholder' => 'Contoh: X-1'],
                ['name' => 'level', 'label' => 'Tingkat', 'type' => 'text', 'maxlength' => 10, 'placeholder' => 'X, XI, XII'],
                ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'maxlength' => 50],
                [
                    'name' => 'homeroom_employee_id',
                    'label' => 'Wali kelas',
                    'type' => 'select',
                    'options' => Employee::orderBy('nama_lengkap')->pluck('nama_lengkap', 'pegawai_id')->all(),
                ],
                ['name' => 'is_active', 'label' => 'Kelas aktif', 'type' => 'checkbox', 'help' => 'Nonaktifkan bila kelas sudah tidak dipakai.'],
            ],
        ]);
    }

    private function validated(Request $request, ?SchoolClass $schoolClass = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('classes', 'name')->ignore($schoolClass?->id)],
            'level' => ['nullable', 'string', 'max:10'],
            'code' => ['nullable', 'string', 'max:50'],
            'homeroom_employee_id' => ['nullable', 'integer', 'exists:pegawai,pegawai_id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
