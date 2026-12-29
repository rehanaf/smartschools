<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Holiday;
use App\Models\SchoolHour;
use App\Models\SchoolLocation;
use App\Models\SchoolProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Impor sekali jalan profil sekolah dari Digisensi (read-only).
 * Setelah diimpor, data menjadi milik hub dan boleh diedit di panel admin.
 */
class DigisensiProfileImporter
{
    public function import(): array
    {
        $db = DB::connection('digisensi');
        $setting = $db->table('setting')->first();

        if (! $setting) {
            throw new \RuntimeException('Tabel setting Digisensi kosong.');
        }

        $profile = SchoolProfile::current();
        $profile->fill([
            'name' => $this->text($setting->nama_sekolah ?? null) ?: ($this->text($setting->site_name ?? null) ?: 'SMAN 7 Cirebon'),
            'npsn' => $this->text($setting->npsn ?? null),
            'ministry' => $this->text($setting->kementrian ?? null),
            'address' => $this->text($setting->site_address ?? null),
            'village' => $this->text($setting->desa ?? null),
            'district' => $this->text($setting->kecamatan ?? null),
            'city' => $this->text($setting->kabupaten ?? null),
            'province' => $this->text($setting->propinsi ?? null),
            'phone' => $this->text($setting->site_phone ?? null),
            'email' => $this->text($setting->site_email ?? null),
            'website' => $this->text($setting->site_url ?? null),
            'headmaster_name' => $this->text($setting->kepala_sekolah ?? null),
            'headmaster_nip' => $this->text($setting->nip_kepala_sekolah ?? null),
            'timezone' => $this->text($setting->timezone ?? null) ?: 'Asia/Jakarta',
            'logo' => $this->copyImage($this->text($setting->site_logo ?? null)),
            'favicon' => $this->copyImage($this->text($setting->site_favicon ?? null)),
            'letterhead' => $this->copyImage($this->text($setting->site_kop ?? null)),
            'signature' => $this->copyImage($this->text($setting->ttd_kepsek ?? null)),
            'stamp' => $this->copyImage($this->text($setting->stempel ?? null)),
        ])->save();

        $hours = 0;
        foreach ($db->table('jam_sekolah')->get() as $row) {
            $day = $this->dayName($row->hari ?? null);
            $type = strtolower($this->text($row->tipe ?? null));

            if ($day === null || ! in_array($type, ['siswa', 'guru', 'staff'], true)) {
                continue;
            }

            $checkIn = $this->time($row->jam_masuk ?? null);
            $lateAfter = $this->time($row->jam_telat ?? null);
            $checkOut = $this->time($row->jam_pulang ?? null);

            // Baris tanpa jam sama sekali (umumnya tipe staff) tidak berguna di hub.
            if ($checkIn === null && $lateAfter === null && $checkOut === null) {
                continue;
            }

            SchoolHour::updateOrCreate(
                ['day' => $day, 'type' => $type],
                [
                    'check_in' => $checkIn,
                    'late_after' => $lateAfter,
                    'check_out' => $checkOut,
                    'is_active' => strtoupper($this->text($row->active ?? null)) === 'Y',
                ]
            );
            $hours++;
        }

        // Bersihkan baris lama yang seluruh jamnya kosong (hasil impor versi sebelumnya).
        SchoolHour::whereNull('check_in')->whereNull('late_after')->whereNull('check_out')->delete();

        $locations = 0;
        foreach ($db->table('lokasi')->get() as $row) {
            if (strtoupper($this->text($row->lokasi_status ?? null)) !== 'Y') {
                continue;
            }

            SchoolLocation::updateOrCreate(
                ['name' => $this->text($row->lokasi_nama ?? null) ?: 'Lokasi Sekolah'],
                [
                    'address' => $this->text($row->lokasi_alamat ?? null),
                    'latitude' => (float) ($row->lokasi_latitude ?? 0),
                    'longitude' => (float) ($row->lokasi_longitude ?? 0),
                    'radius' => max(10, (int) ($row->lokasi_radius ?? 75)),
                    'is_active' => true,
                ]
            );
            $locations++;
        }

        $holidays = 0;
        $since = Carbon::today()->subYear()->toDateString();
        foreach ($db->table('libur_nasional')->where('libur_tanggal', '>=', $since)->get() as $row) {
            Holiday::updateOrCreate(
                ['date' => Carbon::parse($row->libur_tanggal)->toDateString()],
                ['name' => $this->text($row->keterangan ?? null) ?: 'Hari libur', 'is_national' => true]
            );
            $holidays++;
        }

        $years = 0;
        foreach ($db->table('tahun_ajaran')->get() as $row) {
            $name = $this->text($row->tahun_ajaran ?? null);
            if ($name === null || ! preg_match('/^\d{4}\/\d{4}$/', $name)) {
                continue;
            }

            [$startYear, $endYear] = array_map('intval', explode('/', $name));
            $year = AcademicYear::firstOrCreate(
                ['name' => $name, 'semester' => 'Ganjil'],
                [
                    'start_date' => sprintf('%d-07-01', $startYear),
                    'end_date' => sprintf('%d-06-30', $endYear),
                    'is_active' => false,
                ]
            );

            if (! AcademicYear::where('is_active', true)->exists()) {
                $year->update(['is_active' => true]);
            }
            $years++;
        }

        return [
            'profile' => 1,
            'hours' => $hours,
            'locations' => $locations,
            'holidays' => $holidays,
            'years' => $years,
        ];
    }

    /**
     * Salin file gambar dari folder sw-content Digisensi ke public/sw-content hub.
     */
    private function copyImage(?string $filename): ?string
    {
        if ($filename === null) {
            return null;
        }

        $base = basename($filename);
        $target = public_path('sw-content/'.$base);

        if (! is_file($target)) {
            $sources = [
                base_path('../digisensi/sw-content/'.$base),
                base_path('../html/digisensi/sw-content/'.$base),
                '/var/www/digisensi/sw-content/'.$base,
                '/var/www/html/digisensi/sw-content/'.$base,
            ];

            foreach ($sources as $source) {
                if (is_file($source) && @copy($source, $target)) {
                    break;
                }
            }
        }

        return $base;
    }

    private function text(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text !== '' ? $text : null;
    }

    private function time(mixed $value): ?string
    {
        $text = $this->text($value);
        if ($text === null || $text === '00:00:00' || $text === '00:00') {
            return null;
        }

        return strlen($text) === 5 ? $text.':00' : $text;
    }

    private function dayName(mixed $value): ?string
    {
        $day = mb_convert_case($this->text($value) ?? '', MB_CASE_TITLE, 'UTF-8');

        return in_array($day, SchoolHour::DAYS, true) ? $day : null;
    }
}
