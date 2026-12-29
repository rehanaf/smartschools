<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use Illuminate\Support\Facades\DB;

/**
 * Impor master mapel dan draft jadwal mengajar dari Digisensi.
 * Data jadwal Digisensi saat ini hanya contoh lama, jadi hasil impor
 * diperlakukan sebagai draft yang perlu dilengkapi di hub.
 */
class DigisensiMasterImporter
{
    public function subjects(): array
    {
        $imported = 0;

        foreach (DB::connection('digisensi')->table('mata_pelajaran')->get() as $row) {
            $name = trim((string) ($row->nama_mapel ?? ''));
            if ($name === '') {
                continue;
            }

            Subject::updateOrCreate(
                ['name' => $name],
                ['code' => trim((string) ($row->kode ?? '')) ?: null]
            );
            $imported++;
        }

        return ['subjects' => $imported];
    }

    public function schedules(): array
    {
        $classes = SchoolClass::query()->pluck('id', 'name');
        $subjects = Subject::query()->pluck('id', 'name');
        $employees = Employee::query()->pluck('pegawai_id', 'nama_lengkap');

        $mapelNames = DB::connection('digisensi')->table('mata_pelajaran')->pluck('nama_mapel', 'id');
        $employeeNames = DB::connection('digisensi')->table('pegawai')->pluck('nama_lengkap', 'pegawai_id');

        $imported = 0;
        $skipped = 0;

        foreach (DB::connection('digisensi')->table('jadwal_mengajar')->get() as $row) {
            $className = trim((string) ($row->kelas ?? ''));
            $subjectName = trim((string) ($mapelNames[$row->mata_pelajaran] ?? ''));
            $employeeName = trim((string) ($employeeNames[$row->pegawai] ?? ''));
            $day = $this->dayName($row->hari ?? null);

            $classId = $classes[$className] ?? null;
            $subjectId = $subjects[$subjectName] ?? null;
            $employeeId = $employees[$employeeName] ?? null;

            if (! $classId || ! $subjectId || $day === null) {
                $skipped++;

                continue;
            }

            TeachingSchedule::updateOrCreate(
                [
                    'class_id' => $classId,
                    'subject_id' => $subjectId,
                    'day' => $day,
                    'start_time' => $this->time($row->dari_jam ?? null),
                ],
                [
                    'employee_id' => $employeeId,
                    'end_time' => $this->time($row->sampai_jam ?? null),
                    'is_active' => true,
                ]
            );
            $imported++;
        }

        return ['schedules' => $imported, 'skipped' => $skipped];
    }

    private function dayName(mixed $value): ?string
    {
        $day = mb_convert_case(trim((string) $value), MB_CASE_TITLE, 'UTF-8');

        return in_array($day, TeachingSchedule::DAYS, true) ? $day : null;
    }

    private function time(mixed $value): ?string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        return strlen($text) === 5 ? $text.':00' : $text;
    }
}
