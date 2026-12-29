<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Services\DigisensiAcademic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicController extends Controller
{
    use ExportsTables;

    public function index(Request $request, DigisensiAcademic $academic)
    {
        $date = $academic->normalizeDate($request->query('tanggal'));
        $available = $academic->available();

        $summary = $available ? $academic->summary($date) : [
            'date' => $date,
            'school_day' => false,
            'students' => 0,
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'not_out' => 0,
            'first_in' => null,
            'last_in' => null,
            'by_status' => [],
        ];
        $trend = $available ? $academic->trend(14) : [];
        $classes = $available ? $academic->classes($date) : [];
        $watchlist = $available ? $academic->watchlist(30, $date) : ['late' => [], 'absent' => [], 'since' => $date, 'date' => $date];
        $events = $available ? $academic->events(30, $date) : ['izin' => [], 'izin_total' => 0, 'violations' => 0, 'days' => 30, 'since' => $date, 'date' => $date];
        
        $records = [];
        if ($available) {
            try {
                $records = $academic->records($date, 200);
            } catch (\Throwable) {
                $records = [];
            }
        }

        return view('admin.academic.index', compact(
            'date',
            'available',
            'summary',
            'trend',
            'classes',
            'watchlist',
            'events',
            'records'
        ) + ['exportRoute' => 'admin.academic.export']);
    }

    public function export(Request $request, DigisensiAcademic $academic)
    {
        $date = $academic->normalizeDate($request->query('tanggal'));
        $available = $academic->available();
        $classes = $available ? $academic->classes($date) : [];

        $rows = collect($classes)->map(fn ($class) => [
            $class['class'] ?? '—',
            $class['total'] ?? 0,
            $class['present'] ?? 0,
            $class['late'] ?? 0,
            $class['absent'] ?? 0,
            ($class['present_pct'] ?? 0).'%',
        ]);

        return $this->exportTable(
            $request,
            'Rekap Kehadiran per Kelas',
            ['Kelas', 'Siswa', 'Hadir', 'Terlambat', 'Belum Absen', 'Kehadiran'],
            $rows,
            ['Tanggal: '.$date],
            'rekap-kehadiran-kelas'
        );
    }

    public function attendance(Request $request, DigisensiAcademic $academic)
    {
        $date = $academic->normalizeDate($request->query('tanggal'));
        $available = $academic->available();

        $records = [];
        if ($available) {
            try {
                $records = $academic->records($date, 200);
            } catch (\Throwable) {
                $records = [];
            }
        }

        return view('admin.academic.attendance', compact('date', 'available', 'records') + [
            'exportRoute' => 'admin.academic.attendance-export',
        ]);
    }

    public function exportAttendance(Request $request, DigisensiAcademic $academic)
    {
        $date = $academic->normalizeDate($request->query('tanggal'));
        $available = $academic->available();
        $records = [];

        if ($available) {
            try {
                $records = $academic->records($date, 200);
            } catch (\Throwable) {
                $records = [];
            }
        }

        $rows = collect($records)->map(fn ($rec) => [
            ! empty($rec['absen_in']) ? substr((string) $rec['absen_in'], 0, 8) : '—',
            $rec['name'] ?? '—',
            $rec['class'] ?: '—',
            $rec['nisn'] ?: '—',
            $rec['status_masuk'] ?: 'Hadir',
            ! empty($rec['absen_out']) ? substr((string) $rec['absen_out'], 0, 8) : 'Belum',
            $rec['keterangan'] ?: '—',
        ]);

        return $this->exportTable(
            $request,
            'Log Kehadiran Siswa',
            ['Waktu Masuk', 'Nama Siswa', 'Kelas', 'NISN', 'Status Masuk', 'Jam Pulang', 'Keterangan'],
            $rows,
            ['Tanggal: '.$date],
            'log-kehadiran-'.$date
        );
    }

    public function attendanceStudents(Request $request, DigisensiAcademic $academic)
    {
        $date = $academic->normalizeDate($request->query('tanggal'));
        $kelas = trim((string) $request->query('kelas', ''));
        $available = $academic->available();

        $records = [];
        if ($available) {
            try {
                $rawRecords = $academic->records($date, 1000);
                if ($kelas !== '') {
                    $records = array_values(array_filter($rawRecords, fn($r) => strcasecmp(trim($r['class'] ?? ''), $kelas) === 0));
                } else {
                    $records = $rawRecords;
                }
            } catch (\Throwable) {
                $records = [];
            }
        }

        $classes = \App\Models\SchoolClass::orderBy('name')->pluck('name')->toArray();

        return view('admin.academic.attendance-students', compact('date', 'available', 'records', 'classes', 'kelas') + [
            'exportRoute' => 'admin.academic.attendance-export',
        ]);
    }

    public function attendanceTeachers(Request $request, DigisensiAcademic $academic)
    {
        $date = $academic->normalizeDate($request->query('tanggal'));
        $available = $academic->available();

        $records = [];
        $table = \Illuminate\Support\Facades\Schema::hasTable('absen_pegawai') ? 'absen_pegawai' : 'employee_attendances';

        if ($available) {
            try {
                $rawAtt = DB::connection('digisensi')->table($table)
                    ->where('tanggal', $date)
                    ->orderByDesc('absen_in')
                    ->get();

                foreach ($rawAtt as $att) {
                    $t = DB::table('pegawai')->where('pegawai_id', $att->pegawai_id)->first();
                    $records[] = [
                        'name' => $t->nama_lengkap ?? 'Pegawai #' . $att->pegawai_id,
                        'nip' => $t->nip ?? '—',
                        'jabatan' => ucfirst($t->jabatan ?? 'guru'),
                        'absen_in' => $att->absen_in ?? null,
                        'absen_out' => $att->absen_out ?? null,
                        'status_masuk' => $att->status_masuk ?? 'Hadir',
                        'keterangan' => $att->keterangan ?? '—',
                    ];
                }
            } catch (\Throwable) {
                $records = [];
            }
        }

        return view('admin.academic.attendance-teachers', compact('date', 'available', 'records') + [
            'exportRoute' => 'admin.academic.attendance',
        ]);
    }
}
