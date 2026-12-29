<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Concerns\ResolvesPortalAccount;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Models\ViolationType;
use Illuminate\Http\Request;

class StudentViolationController extends Controller
{
    use ExportsTables, ResolvesPortalAccount;

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $violations = $this->filteredQuery($request)->orderByDesc('tanggal')->orderByDesc('pelanggaran_id')->paginate(25)->withQueryString();
        $violationTypes = ViolationType::orderBy('violation_types')->get();
        $students = Student::with('schoolClass')->orderBy('full_name')->get(['id', 'full_name', 'nisn', 'class_id']);
        $exportRoute = 'admin.violations.export';

        return view('admin.violations.index', compact('violations', 'violationTypes', 'students', 'search', 'exportRoute'));
    }

    public function export(Request $request)
    {
        $violations = $this->filteredQuery($request)->orderByDesc('tanggal')->orderByDesc('pelanggaran_id')->get();

        $rows = $violations->map(fn (StudentViolation $v) => [
            $v->tanggal?->format('Y-m-d') ?? '',
            $v->student?->full_name ?? 'Siswa #'.$v->user_id,
            $v->student?->nisn ?? '—',
            $v->kelas ?? $v->student?->schoolClass?->name ?? '—',
            $v->violation_types ?? $v->violationType?->violation_types ?? '—',
            $v->bobot,
        ]);

        return $this->exportTable(
            $request,
            'Riwayat Pelanggaran Siswa',
            ['Tanggal', 'Siswa', 'NISN', 'Kelas', 'Jenis Pelanggaran', 'Bobot Poin'],
            $rows,
            [$request->filled('q') ? 'Cari: '.$request->query('q') : null],
            'pelanggaran-siswa'
        );
    }

    private function filteredQuery(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $query = StudentViolation::with(['student.schoolClass', 'violationType']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('kelas', 'like', $like)
                    ->orWhere('violation_types', 'like', $like)
                    ->orWhereHas('student', function ($sq) use ($like) {
                        $sq->where('full_name', 'like', $like)
                            ->orWhere('nisn', 'like', $like);
                    });
            });
        }

        return $query;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:students,id'],
            'bentuk_pelanggaran_id' => ['required', 'exists:violation_types,bentuk_pelanggaran_id'],
            'tanggal' => ['required', 'date'],
        ]);

        $student = Student::with('schoolClass')->findOrFail($data['user_id']);
        $vType = ViolationType::findOrFail($data['bentuk_pelanggaran_id']);

        StudentViolation::create([
            'user_id' => $this->portalAccountId($student),
            'kelas' => $student->schoolClass?->name ?? '',
            'jenis_pelanggaran' => $vType->bentuk_pelanggaran_id,
            'violation_types' => $vType->violation_types,
            'bobot' => (int) $vType->bobot,
            'tanggal' => $data['tanggal'],
            'time' => now()->format('H:i:s'),
            'pegawai_id' => auth()->id() ?? 1,
        ]);

        return back()->with('status', 'Pelanggaran siswa berhasil dicatat.');
    }

    public function destroy(StudentViolation $studentViolation)
    {
        $studentViolation->delete();

        return back()->with('status', 'Data pelanggaran dihapus.');
    }

    public function typesIndex()
    {
        $types = ViolationType::orderBy('violation_types')->paginate(25);
        $exportRoute = 'admin.violations.types.export';

        return view('admin.violations.types-index', compact('types', 'exportRoute'));
    }

    public function typesExport(Request $request)
    {
        $types = ViolationType::orderBy('violation_types')->get();

        $rows = $types->map(fn (ViolationType $type) => [
            $type->bentuk_pelanggaran_id,
            $type->violation_types,
            $type->bobot,
        ]);

        return $this->exportTable(
            $request,
            'Master Jenis Pelanggaran',
            ['ID', 'Bentuk Pelanggaran', 'Bobot Poin'],
            $rows,
            [],
            'master-jenis-pelanggaran'
        );
    }

    public function typesStore(Request $request)
    {
        $data = $request->validate([
            'violation_types' => ['required', 'string', 'max:150'],
            'bobot' => ['required', 'integer', 'min:0'],
        ]);

        ViolationType::create([
            'violation_types' => $data['violation_types'],
            'bobot' => $data['bobot'],
            'kategori_pelanggaran_id' => 1,
        ]);

        return back()->with('status', 'Jenis pelanggaran berhasil ditambahkan.');
    }

    public function typesDestroy(ViolationType $violationType)
    {
        $violationType->delete();

        return back()->with('status', 'Jenis pelanggaran dihapus.');
    }
}
