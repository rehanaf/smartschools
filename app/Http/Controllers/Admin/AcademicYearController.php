<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    use ExportsTables;

    public function index()
    {
        $years = AcademicYear::orderByDesc('name')->orderBy('semester')->get();

        return view('admin.profile.years', compact('years') + [
            'exportRoute' => 'admin.profile.years.export',
        ]);
    }

    public function export(Request $request)
    {
        $years = AcademicYear::orderByDesc('name')->orderBy('semester')->get();

        $rows = $years->map(fn (AcademicYear $year) => [
            $year->name,
            $year->semester,
            ($year->start_date?->format('d M Y') ?? '—').' — '.($year->end_date?->format('d M Y') ?? '—'),
            $year->is_active ? 'Aktif' : 'Nonaktif',
        ]);

        return $this->exportTable(
            $request,
            'Tahun Ajaran',
            ['Tahun', 'Semester', 'Periode', 'Status'],
            $rows,
            [],
            'tahun-ajaran'
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $exists = AcademicYear::where('name', $data['name'])->where('semester', $data['semester'])->exists();
        if ($exists) {
            return back()->with('error', 'Tahun ajaran dan semester tersebut sudah ada.')->withInput();
        }

        AcademicYear::create([
            'name' => $data['name'],
            'semester' => $data['semester'],
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'is_active' => ! AcademicYear::where('is_active', true)->exists(),
        ]);

        return back()->with('status', 'Tahun ajaran ditambahkan.');
    }

    public function activate(AcademicYear $year)
    {
        AcademicYear::query()->update(['is_active' => false]);
        $year->update(['is_active' => true]);

        return back()->with('status', 'Tahun ajaran '.$year->name.' '.$year->semester.' diaktifkan.');
    }

    public function destroy(AcademicYear $year)
    {
        if ($year->classes()->exists()) {
            return back()->with('error', 'Tahun ajaran masih dipakai oleh kelas.');
        }

        $year->delete();

        return back()->with('status', 'Tahun ajaran dihapus.');
    }
}
