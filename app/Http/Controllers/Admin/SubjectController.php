<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    use ExportsTables;

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $rows = $this->filteredQuery($request)->orderBy('name')->paginate(25)->withQueryString();
        $columns = $this->tableColumns();

        return view('admin.crud.index', [
            'title' => 'Mata Pelajaran',
            'subtitle' => 'Daftar mapel untuk jadwal mengajar dan e-raport.',
            'columns' => $columns,
            'rows' => $rows,
            'search' => $search,
            'searchPlaceholder' => 'Cari nama atau kode mapel…',
            'filters' => [],
            'sort' => 'name',
            'dir' => 'asc',
            'exportRoute' => 'admin.subjects.export',
            'editUrl' => fn (Subject $s) => route('admin.subjects.edit', $s),
            'createUrl' => route('admin.subjects.create'),
        ]);
    }

    public function export(Request $request)
    {
        $subjects = $this->filteredQuery($request)->orderBy('name')->get();
        $columns = $this->tableColumns();

        return $this->exportTable(
            $request,
            'Mata Pelajaran',
            $this->exportHeaders($columns),
            $this->exportRows($columns, $subjects),
            [$request->filled('q') ? 'Cari: '.$request->query('q') : null],
            'data-mapel'
        );
    }

    private function filteredQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $query = Subject::withCount(['teachingSchedules', 'grades']);

        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'));
        }

        return $query;
    }

    private function tableColumns(): array
    {
        return [
            ['label' => 'Kode', 'value' => fn (Subject $s) => $s->code ?: '—', 'class' => 'mono'],
            ['label' => 'Mata pelajaran', 'value' => fn (Subject $s) => $s->name, 'class' => 'strong'],
            ['label' => 'Jadwal', 'value' => fn (Subject $s) => (string) $s->teaching_schedules_count, 'class' => 'num'],
            ['label' => 'Nilai', 'value' => fn (Subject $s) => (string) $s->grades_count, 'class' => 'num'],
        ];
    }

    public function create()
    {
        return $this->form(new Subject());
    }

    public function store(Request $request)
    {
        Subject::create($this->validated($request));

        return redirect()->route('admin.subjects.index')->with('status', 'Mata pelajaran ditambahkan.');
    }

    public function edit(Subject $subject)
    {
        return $this->form($subject);
    }

    public function update(Request $request, Subject $subject)
    {
        $subject->update($this->validated($request, $subject));

        return redirect()->route('admin.subjects.index')->with('status', 'Mata pelajaran disimpan.');
    }

    public function destroy(Subject $subject)
    {
        if ($subject->teachingSchedules()->exists() || $subject->grades()->exists()) {
            return back()->with('error', 'Mapel masih dipakai pada jadwal atau nilai.');
        }

        $subject->delete();

        return back()->with('status', 'Mata pelajaran dihapus.');
    }


    private function form(Subject $model)
    {
        return view('admin.crud.form', [
            'title' => $model->exists ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran',
            'subtitle' => $model->exists ? $model->name : 'Mapel baru',
            'model' => $model,
            'action' => $model->exists ? route('admin.subjects.update', $model) : route('admin.subjects.store'),
            'method' => $model->exists ? 'PUT' : 'POST',
            'backUrl' => route('admin.subjects.index'),
            'deleteUrl' => $model->exists ? route('admin.subjects.destroy', $model) : null,
            'fields' => [
                ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'maxlength' => 30, 'placeholder' => 'Contoh: MTK'],
                ['name' => 'name', 'label' => 'Nama mata pelajaran', 'type' => 'text', 'required' => true, 'maxlength' => 100],
            ],
        ]);
    }

    private function validated(Request $request, ?Subject $subject = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:100', Rule::unique('subjects', 'name')->ignore($subject?->id)],
        ]);
    }
}
