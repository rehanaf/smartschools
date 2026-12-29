<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    use ExportsTables;

    public function index()
    {
        $holidays = Holiday::orderByDesc('date')->paginate(40);
        $exportRoute = 'admin.profile.holidays.export';

        return view('admin.profile.holidays', compact('holidays', 'exportRoute'));
    }

    public function export(Request $request)
    {
        $holidays = Holiday::orderByDesc('date')->get();

        $rows = $holidays->map(fn (Holiday $holiday) => [
            $holiday->date?->format('Y-m-d') ?? '',
            $holiday->date?->translatedFormat('l') ?? '—',
            $holiday->name,
            $holiday->is_national ? 'Nasional' : 'Sekolah',
        ]);

        return $this->exportTable(
            $request,
            'Hari Libur',
            ['Tanggal', 'Hari', 'Keterangan', 'Jenis'],
            $rows,
            [],
            'hari-libur'
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:150'],
            'is_national' => ['nullable', 'boolean'],
        ]);

        Holiday::create([
            'date' => $data['date'],
            'name' => $data['name'],
            'is_national' => $request->boolean('is_national'),
        ]);

        return back()->with('status', 'Hari libur ditambahkan.');
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();

        return back()->with('status', 'Hari libur dihapus.');
    }
}
