<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\SchoolHour;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolHourController extends Controller
{
    use ExportsTables;

    public function index()
    {
        $days = SchoolHour::DAYS;
        $hours = $this->sortedHours();

        return view('admin.profile.hours', compact('hours', 'days') + [
            'exportRoute' => 'admin.profile.hours.export',
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->sortedHours()->map(fn (SchoolHour $hour) => [
            $hour->day,
            $hour->typeLabel(),
            $hour->check_in ? substr((string) $hour->check_in, 0, 5) : '—',
            $hour->late_after ? substr((string) $hour->late_after, 0, 5) : '—',
            $hour->check_out ? substr((string) $hour->check_out, 0, 5) : '—',
            $hour->is_active ? 'Aktif' : 'Nonaktif',
        ]);

        return $this->exportTable(
            $request,
            'Jam Sekolah',
            ['Hari', 'Tipe', 'Masuk', 'Batas Terlambat', 'Pulang', 'Status'],
            $rows,
            [],
            'jam-sekolah'
        );
    }

    private function sortedHours()
    {
        $days = SchoolHour::DAYS;

        return SchoolHour::query()->get()
            ->sortBy(function (SchoolHour $hour) use ($days) {
                $dayIndex = array_search($hour->day, $days, true);

                return sprintf('%02d-%s', $dayIndex === false ? 99 : $dayIndex, $hour->type);
            })
            ->values();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'day' => ['required', Rule::in(SchoolHour::DAYS)],
            'type' => ['required', Rule::in(array_keys(SchoolHour::TYPES))],
            'check_in' => ['nullable', 'date_format:H:i'],
            'late_after' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $exists = SchoolHour::where('day', $data['day'])->where('type', $data['type'])->exists();
        if ($exists) {
            return back()->with('error', 'Jam untuk hari dan tipe tersebut sudah ada.')->withInput();
        }

        SchoolHour::create([
            'day' => $data['day'],
            'type' => $data['type'],
            'check_in' => $data['check_in'] ?? null,
            'late_after' => $data['late_after'] ?? null,
            'check_out' => $data['check_out'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Jam sekolah ditambahkan.');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'hours' => ['required', 'array'],
            'hours.*.id' => ['required', 'integer', 'exists:school_hours,id'],
            'hours.*.check_in' => ['nullable', 'date_format:H:i'],
            'hours.*.late_after' => ['nullable', 'date_format:H:i'],
            'hours.*.check_out' => ['nullable', 'date_format:H:i'],
            'hours.*.is_active' => ['nullable', 'boolean'],
        ]);

        $updated = 0;
        foreach ($data['hours'] as $row) {
            $hour = SchoolHour::find($row['id']);
            if (! $hour) {
                continue;
            }

            $hour->update([
                'check_in' => $row['check_in'] ?? null,
                'late_after' => $row['late_after'] ?? null,
                'check_out' => $row['check_out'] ?? null,
                'is_active' => (bool) ($row['is_active'] ?? false),
            ]);
            $updated++;
        }

        return back()->with('status', $updated.' baris jam sekolah disimpan.');
    }

    public function destroy(SchoolHour $hour)
    {
        $hour->delete();

        return back()->with('status', 'Jam sekolah dihapus.');
    }
}
