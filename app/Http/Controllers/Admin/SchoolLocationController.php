<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\SchoolLocation;
use Illuminate\Http\Request;

class SchoolLocationController extends Controller
{
    use ExportsTables;

    public function index()
    {
        $locations = SchoolLocation::orderBy('name')->get();

        return view('admin.profile.locations', compact('locations') + [
            'exportRoute' => 'admin.profile.locations.export',
        ]);
    }

    public function export(Request $request)
    {
        $locations = SchoolLocation::orderBy('name')->get();

        $rows = $locations->map(fn (SchoolLocation $location) => [
            $location->name,
            $location->address ?: '—',
            $location->latitude.', '.$location->longitude,
            $location->radius,
            $location->is_active ? 'Aktif' : 'Nonaktif',
        ]);

        return $this->exportTable(
            $request,
            'Titik Lokasi Absensi',
            ['Nama', 'Alamat', 'Koordinat', 'Radius (m)', 'Status'],
            $rows,
            [],
            'titik-lokasi'
        );
    }

    public function create()
    {
        $location = new SchoolLocation(['radius' => 75, 'is_active' => true]);

        return view('admin.profile.location-form', [
            'location' => $location,
            'action' => route('admin.profile.locations.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request)
    {
        SchoolLocation::create($this->validated($request));

        return redirect()->route('admin.profile.locations.index')->with('status', 'Lokasi absensi ditambahkan.');
    }

    public function edit(SchoolLocation $location)
    {
        return view('admin.profile.location-form', [
            'location' => $location,
            'action' => route('admin.profile.locations.update', $location),
            'method' => 'PUT',
            'deleteUrl' => route('admin.profile.locations.destroy', $location),
        ]);
    }

    public function update(Request $request, SchoolLocation $location)
    {
        $location->update($this->validated($request));

        return redirect()->route('admin.profile.locations.index')->with('status', 'Lokasi absensi disimpan.');
    }

    public function destroy(SchoolLocation $location)
    {
        $location->delete();

        return redirect()->route('admin.profile.locations.index')->with('status', 'Lokasi absensi dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['required', 'integer', 'between:10,1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
