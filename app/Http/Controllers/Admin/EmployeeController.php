<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    use ExportsTables;

    private const GENDERS = ['Laki-laki' => 'Laki-laki', 'Perempuan' => 'Perempuan'];

    private const POSITIONS = ['guru' => 'Guru', 'tendik' => 'Tenaga kependidikan'];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $rows = $this->filteredQuery($request)->orderBy('nama_lengkap')->paginate(25)->withQueryString();
        $columns = $this->tableColumns();

        return view('admin.crud.index', [
            'title' => 'Data Pegawai',
            'subtitle' => 'Guru dan tenaga kependidikan pada salinan data hub.',
            'columns' => $columns,
            'rows' => $rows,
            'search' => $search,
            'searchPlaceholder' => 'Cari nama, NIP, atau email…',
            'filters' => [
                [
                    'name' => 'status',
                    'label' => 'Semua status',
                    'selected' => (string) $request->query('status', ''),
                    'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'],
                ],
            ],
            'sort' => 'nama_lengkap',
            'dir' => 'asc',
            'exportRoute' => 'admin.employees.export',
            'editUrl' => fn (Employee $e) => route('admin.employees.edit', $e),
            'createUrl' => route('admin.employees.create'),
        ]);
    }

    public function export(Request $request)
    {
        $employees = $this->filteredQuery($request)->orderBy('nama_lengkap')->get();
        $columns = $this->tableColumns();

        return $this->exportTable(
            $request,
            'Data Pegawai',
            $this->exportHeaders($columns),
            $this->exportRows($columns, $employees),
            [
                $request->filled('q') ? 'Cari: '.$request->query('q') : null,
                $request->filled('status') ? 'Status: '.$request->query('status') : null,
            ],
            'data-pegawai'
        );
    }

    private function filteredQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $query = Employee::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('nama_lengkap', 'like', $like)
                    ->orWhere('nip', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        if (in_array($status = $request->query('status'), ['active', 'inactive'], true)) {
            $query->where('active', $status === 'active' ? 'Y' : 'N');
        }

        return $query;
    }

    private function tableColumns(): array
    {
        return [
            ['label' => 'NIP', 'value' => fn (Employee $e) => $e->nip ?: '—', 'class' => 'mono'],
            ['label' => 'Nama', 'value' => fn (Employee $e) => $e->nama_lengkap, 'class' => 'strong'],
            ['label' => 'Jabatan', 'value' => fn (Employee $e) => $e->jabatan ?: '—'],
            ['label' => 'Email', 'value' => fn (Employee $e) => $e->email ?: '—', 'class' => 'tiny'],
            ['label' => 'Telepon', 'value' => fn (Employee $e) => $e->telp ?: '—', 'class' => 'mono'],
            ['label' => 'Status', 'badge' => fn (Employee $e) => [
                'label' => $e->active === 'Y' ? 'Aktif' : 'Nonaktif',
                'tone' => $e->active === 'Y' ? 'ok' : 'gray',
            ]],
        ];
    }

    public function create()
    {
        return $this->form(new Employee(['jabatan' => 'guru', 'active' => 'Y']));
    }

    public function store(Request $request)
    {
        (new Employee($this->validated($request)))
            ->forceFill(['tanggal_registrasi' => now(), 'tanggal_login' => now()])
            ->save();

        return redirect()->route('admin.employees.index')->with('status', 'Pegawai berhasil ditambahkan.');
    }

    public function edit(Employee $employee)
    {
        return $this->form($employee);
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->validated($request, $employee));

        return redirect()->route('admin.employees.index')->with('status', 'Data pegawai berhasil disimpan.');
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();

        return back()->with('status', 'Pegawai dihapus.');
    }

    private function form(Employee $model)
    {
        return view('admin.crud.form', [
            'title' => $model->exists ? 'Ubah Pegawai' : 'Tambah Pegawai',
            'subtitle' => $model->exists ? $model->nama_lengkap : 'Pegawai baru',
            'model' => $model,
            'action' => $model->exists ? route('admin.employees.update', $model) : route('admin.employees.store'),
            'method' => $model->exists ? 'PUT' : 'POST',
            'backUrl' => route('admin.employees.index'),
            'deleteUrl' => $model->exists ? route('admin.employees.destroy', $model) : null,
            'fields' => [
                ['name' => 'nip', 'label' => 'NIP', 'type' => 'text', 'required' => true, 'maxlength' => 30],
                ['name' => 'nama_lengkap', 'label' => 'Nama lengkap', 'type' => 'text', 'required' => true, 'maxlength' => 60],
                ['name' => 'jenis_kelamin', 'label' => 'Jenis kelamin', 'type' => 'select', 'options' => self::GENDERS],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'maxlength' => 60],
                ['name' => 'telp', 'label' => 'Telepon / WhatsApp', 'type' => 'tel', 'maxlength' => 15],
                ['name' => 'jabatan', 'label' => 'Jabatan', 'type' => 'select', 'required' => true, 'options' => self::POSITIONS],
                ['name' => 'active', 'label' => 'Status', 'type' => 'select', 'required' => true, 'options' => ['Y' => 'Aktif', 'N' => 'Nonaktif']],
            ],
        ]);
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'nip' => ['required', 'string', 'max:30', Rule::unique('pegawai', 'nip')->ignore($employee)],
            'nama_lengkap' => ['required', 'string', 'max:60'],
            'jenis_kelamin' => ['nullable', Rule::in(array_keys(self::GENDERS))],
            'email' => ['nullable', 'email', 'max:60'],
            'telp' => ['nullable', 'string', 'max:15'],
            'jabatan' => ['required', Rule::in(array_keys(self::POSITIONS))],
            'active' => ['required', Rule::in(['Y', 'N'])],
        ], [
            'nip.unique' => 'NIP ini sudah dipakai pegawai lain.',
        ]);
    }
}
