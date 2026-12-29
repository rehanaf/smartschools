<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolHour;
use App\Models\SchoolLocation;
use App\Models\SchoolProfile;
use Illuminate\Http\Request;

class SchoolProfileController extends Controller
{
    public function edit()
    {
        $profile = SchoolProfile::current();

        return view('admin.profile.edit', [
            'profile' => $profile,
            'activeYear' => AcademicYear::where('is_active', true)->first(),
            'hoursCount' => SchoolHour::count(),
            'locationsCount' => SchoolLocation::where('is_active', true)->count(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'ministry' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'headmaster_name' => ['nullable', 'string', 'max:150'],
            'headmaster_nip' => ['nullable', 'string', 'max:30'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'motto' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'favicon' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,ico', 'max:2048'],
            'letterhead' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'signature' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'stamp' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
        ]);

        $data['timezone'] = ($data['timezone'] ?? null) ?: 'Asia/Jakarta';

        $profile = SchoolProfile::current();
        $directory = public_path('sw-content');

        foreach (['logo', 'favicon', 'letterhead', 'signature', 'stamp'] as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
                $filename = $field.'-'.date('YmdHis').'-'.bin2hex(random_bytes(4)).'.'.$extension;
                $file->move($directory, $filename);
                $data[$field] = $filename;
            } else {
                unset($data[$field]);
            }
        }

        $profile->update($data);

        return redirect()->route('admin.profile.edit')->with('status', 'Profil sekolah disimpan.');
    }

}
