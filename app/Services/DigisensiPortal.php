<?php

namespace App\Services;

use App\Models\ExternalMap;
use App\Models\Grade;
use App\Models\Holiday;
use App\Models\SchoolHour;
use App\Models\Student;
use App\Models\TeachingSchedule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Live, read-only access to Digisensi for the student/guardian portal.
 * No data is copied into the hub: every request reads the source directly.
 */
class DigisensiPortal
{
    private const LATE_STATUSES = ['Terlambat', 'Telat'];

    private function db()
    {
        return DB::connection();
    }

    public function schoolName(): string
    {
        try {
            $row = $this->db()->table('setting')->select('nama_sekolah', 'site_name')->first();
            $name = trim((string) ($row->nama_sekolah ?? ''));
            if ($name !== '') {
                return $name;
            }
            $name = trim((string) ($row->site_name ?? ''));

            return $name !== '' ? $name : 'SMAN 7 Cirebon';
        } catch (\Throwable) {
            return 'SMAN 7 Cirebon';
        }
    }

    public function authenticateSiswa(string $nisn, string $password): ?array
    {
        $nisn = trim($nisn);
        if ($nisn === '' || $password === '') {
            return null;
        }

        $row = $this->db()->table('user')
            ->select('user_id', 'nisn', 'nama_lengkap', 'kelas', 'active', 'password')
            ->where('nisn', $nisn)
            ->orderByRaw("(password IS NULL OR password = '') ASC")
            ->orderBy('user_id')
            ->first();

        if (! $row || (string) $row->active === 'N') {
            return null;
        }

        if (! password_verify($password, (string) $row->password)) {
            return null;
        }

        return [
            'role' => 'siswa',
            'id' => (int) $row->user_id,
            'name' => trim((string) $row->nama_lengkap),
            'identifier' => (string) $row->nisn,
            'class' => $row->kelas,
            'children' => [(string) $row->nisn],
        ];
    }

    public function authenticateWali(string $email, string $password): ?array
    {
        $email = trim($email);
        if ($email === '' || $password === '') {
            return null;
        }

        $row = $this->db()->table('wali_murid')
            ->select('wali_murid_id', 'email', 'nama_lengkap', 'nisn', 'password')
            ->where('email', $email)
            ->first();

        if (! $row || ! password_verify($password, (string) $row->password)) {
            return null;
        }

        $child = $this->db()->table('user')
            ->select('nisn')
            ->where('nisn', (string) $row->nisn)
            ->orderByRaw("(password IS NULL OR password = '') ASC")
            ->orderBy('user_id')
            ->first();

        if (! $child) {
            return null;
        }

        return [
            'role' => 'wali',
            'id' => (int) $row->wali_murid_id,
            'name' => trim((string) $row->nama_lengkap),
            'identifier' => (string) $row->email,
            'class' => null,
            'children' => [(string) $child->nisn],
        ];
    }

    public function authenticateGuru(string $nip, string $password): ?array
    {
        $nip = trim($nip);
        if ($nip === '' || $password === '') {
            return null;
        }

        $row = $this->db()->table('pegawai')
            ->select('pegawai_id', 'nip', 'nama_lengkap', 'jabatan', 'active', 'password')
            ->where('nip', $nip)
            ->first();

        if (! $row || (string) $row->active === 'N') {
            return null;
        }

        if (! password_verify($password, (string) $row->password)) {
            return null;
        }

        return [
            'role' => 'guru',
            'id' => (int) $row->pegawai_id,
            'name' => trim((string) $row->nama_lengkap),
            'identifier' => (string) $row->nip,
            'jabatan' => $row->jabatan,
            'children' => [],
        ];
    }

    public function guruById(int $pegawaiId): ?array
    {
        $row = $this->db()->table('pegawai')
            ->select('pegawai_id', 'nip', 'nama_lengkap', 'jabatan', 'active')
            ->where('pegawai_id', $pegawaiId)
            ->first();

        return $row ? [
            'id' => (int) $row->pegawai_id,
            'nip' => (string) ($row->nip ?? ''),
            'name' => trim((string) ($row->nama_lengkap ?? '')),
            'jabatan' => $row->jabatan ?? null,
            'email' => null,
            'active' => $row->active ?? 'Y',
        ] : null;
    }

    public function studentByUserId(int $userId): ?array
    {
        $row = $this->db()->table('user')
            ->select('user_id', 'nisn', 'nama_lengkap', 'kelas', 'email', 'active')
            ->where('user_id', $userId)
            ->first();

        return $row ? $this->normalizeStudent($row) : null;
    }

    public function studentByNisn(string $nisn): ?array
    {
        $row = $this->db()->table('user')
            ->select('user_id', 'nisn', 'nama_lengkap', 'kelas', 'email', 'active')
            ->where('nisn', $nisn)
            ->orderByRaw("(password IS NULL OR password = '') ASC")
            ->orderBy('user_id')
            ->first();

        return $row ? $this->normalizeStudent($row) : null;
    }

    private function normalizeStudent(object $row): array
    {
        return [
            'id' => (int) $row->user_id,
            'nisn' => (string) ($row->nisn ?? ''),
            'name' => trim((string) ($row->nama_lengkap ?? '')),
            'class' => $row->kelas,
            'email' => $row->email,
            'active' => $row->active,
        ];
    }

    /**
     * Live attendance snapshot for one student (overall historical records).
     */
    public function attendanceSnapshot(array $student): array
    {
        $userId = (int) $student['id'];
        $class = trim((string) ($student['class'] ?? ''));

        $today = Carbon::today();
        $todayDate = $today->toDateString();

        $columns = [
            'tanggal', 'absen_in', 'absen_out', 'status_masuk', 'status_pulang',
            'kehadiran', 'keterangan',
        ];

        $todayRow = $this->db()->table('absen')
            ->select($columns)
            ->where('user_id', $userId)
            ->where('tanggal', $todayDate)
            ->first();

        $lastRow = $this->db()->table('absen')
            ->select($columns)
            ->where('user_id', $userId)
            ->orderByDesc('tanggal')
            ->orderByDesc('absen_id')
            ->first();

        $allRows = $this->db()->table('absen')
            ->select($columns)
            ->where('user_id', $userId)
            ->orderByDesc('tanggal')
            ->orderByDesc('absen_id')
            ->get();

        $recent = $allRows->take(12);

        $presentDates = $allRows
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();

        $lateCount = $allRows
            ->filter(fn ($r) => in_array((string) $r->status_masuk, self::LATE_STATUSES, true))
            ->count();

        $izinRows = $this->permissionRecords('siswa', $userId)->get();

        $izinCount = $izinRows->where('status', 'Y')->count();
        $presentDays = count($presentDates);
        $totalRecordedDays = max(1, $presentDays + $izinCount);

        return [
            'today' => $todayRow,
            'last' => $lastRow,
            'month' => [
                'label' => 'Rekap Keseluruhan',
                'school_days' => $totalRecordedDays,
                'present_days' => $presentDays,
                'late_count' => $lateCount,
                'izin_days' => $izinCount,
                'alpha_days' => 0,
            ],
            'recent' => $recent,
            'izin' => $izinRows,
        ];
    }

    private function attendancePegawaiTable(): string
    {
        return Schema::hasTable('absen_pegawai') ? 'absen_pegawai' : 'employee_attendances';
    }

    public function guruAttendanceSnapshot(array $guru): array
    {
        $pegawaiId = (int) $guru['id'];
        $today = Carbon::today();
        $todayDate = $today->toDateString();

        $columns = [
            'tanggal', 'absen_in', 'absen_out', 'status_masuk', 'status_pulang',
            'kehadiran',
        ];

        $table = $this->attendancePegawaiTable();

        $todayRow = $this->db()->table($table)
            ->select($columns)
            ->where('pegawai_id', $pegawaiId)
            ->where('tanggal', $todayDate)
            ->first();

        $lastRow = $this->db()->table($table)
            ->select($columns)
            ->where('pegawai_id', $pegawaiId)
            ->orderByDesc('tanggal')
            ->orderByDesc('absen_id')
            ->first();

        $allRows = $this->db()->table($table)
            ->select($columns)
            ->where('pegawai_id', $pegawaiId)
            ->orderByDesc('tanggal')
            ->orderByDesc('absen_id')
            ->get();

        $recent = $allRows->take(12);

        $presentDates = $allRows
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();

        $lateCount = $allRows
            ->filter(fn ($r) => in_array((string) $r->status_masuk, self::LATE_STATUSES, true))
            ->count();

        $presentDays = count($presentDates);
        $totalRecordedDays = max(1, $presentDays);

        return [
            'today' => $todayRow,
            'last' => $lastRow,
            'month' => [
                'label' => 'Rekap Presensi Guru',
                'school_days' => $totalRecordedDays,
                'present_days' => $presentDays,
                'late_count' => $lateCount,
                'izin_days' => 0,
                'alpha_days' => 0,
            ],
            'recent' => $recent,
            'izin' => [],
        ];
    }

    /**
     * Data siswa atau guru yang absensinya boleh dilihat oleh akun portal ini.
     * Akun wali selalu diarahkan ke anaknya lewat NISN, bukan lewat ID wali.
     *
     * @param  array{role: string, id: int|string, children?: list<string>}  $auth
     * @return array<string, mixed>|null
     */
    public function personForAccount(array $auth): ?array
    {
        return match ($auth['role']) {
            'guru' => $this->guruById((int) $auth['id']),
            'wali' => empty($auth['children']) ? null : $this->studentByNisn((string) $auth['children'][0]),
            default => $this->studentByUserId((int) $auth['id']),
        };
    }

    /**
     * Catatan absensi satu siswa atau guru, terbaru di atas.
     */
    public function attendanceRecords(string $role, int $personId): Builder
    {
        [$table, $key] = $role === 'guru'
            ? [$this->attendancePegawaiTable(), 'pegawai_id']
            : ['absen', 'user_id'];

        return $this->db()->table($table)
            ->select('tanggal', 'absen_in', 'absen_out', 'status_masuk', 'status_pulang')
            ->where($key, $personId)
            ->orderByDesc('tanggal')
            ->orderByDesc('absen_id');
    }

    /**
     * Status kehadiran per tanggal untuk satu bulan.
     * Hari tanpa catatan sengaja tidak dianggap alpha: kalender libur sekolah belum lengkap.
     *
     * @return array<string, 'hadir'|'terlambat'|'izin'|'libur'>
     */
    public function monthlyStatuses(string $role, int $personId, Carbon $month): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $range = [$start->toDateString(), $end->toDateString()];
        $statuses = [];

        foreach (Holiday::query()->whereDate('date', '>=', $range[0])->whereDate('date', '<=', $range[1])->pluck('date') as $date) {
            $statuses[Carbon::parse($date)->toDateString()] = 'libur';
        }

        $permissions = $this->permissionRecords($role, $personId)
            ->where('status', 'Y')
            ->where('tanggal', '<=', $range[1])
            ->get();

        foreach ($permissions as $permission) {
            $day = Carbon::parse($permission->tanggal)->max($start);
            $last = Carbon::parse($permission->tanggal_selesai ?: $permission->tanggal)->min($end);

            for (; $day->lte($last); $day = $day->copy()->addDay()) {
                $statuses[$day->toDateString()] = 'izin';
            }
        }

        foreach ($this->attendanceRecords($role, $personId)->whereBetween('tanggal', $range)->get() as $record) {
            $statuses[Carbon::parse($record->tanggal)->toDateString()] =
                in_array((string) $record->status_masuk, self::LATE_STATUSES, true) ? 'terlambat' : 'hadir';
        }

        return $statuses;
    }

    /**
     * Jam masuk dan pulang hari ini dari pengaturan jam sekolah, atau null bila tidak ada jadwal.
     */
    public function todayHours(string $role): ?SchoolHour
    {
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        return SchoolHour::query()
            ->where('day', $days[now()->dayOfWeek])
            ->where('type', $role === 'guru' ? 'guru' : 'siswa')
            ->where('is_active', true)
            ->first();
    }

    /**
     * Jadwal aktif yang diisi admin; jadwal dari tahun ajaran yang tidak aktif tidak ikut.
     *
     * @return Collection<string, Collection<int, TeachingSchedule>>
     */
    public function guruSchedule(int $pegawaiId): Collection
    {
        return TeachingSchedule::query()
            ->with(['schoolClass', 'subject'])
            ->where('employee_id', $pegawaiId)
            ->where('is_active', true)
            ->where(fn ($query) => $query
                ->whereNull('academic_year_id')
                ->orWhereRelation('academicYear', 'is_active', true))
            ->orderBy('start_time')
            ->get()
            ->groupBy('day');
    }

    /**
     * Nilai yang diinput admin di menu raport, per semester (terbaru dulu) lalu per mapel.
     *
     * @return Collection<string, Collection<int, array{subject: string, scores: array<string, float|null>, final: float|null, letter: string|null}>>
     */
    public function studentGrades(string $nisn): Collection
    {
        $student = $nisn === '' ? null : Student::query()->where('nisn', $nisn)->first();

        if (! $student) {
            return collect();
        }

        return Grade::query()
            ->with('subject')
            ->where('student_id', $student->id)
            ->whereIn('type', array_keys(Grade::COMPONENTS))
            ->get()
            ->sortByDesc(fn (Grade $grade) => $grade->academic_year.($grade->semester === 'Genap' ? '2' : '1'))
            ->groupBy(fn (Grade $grade) => trim("Semester {$grade->semester} {$grade->academic_year}"))
            ->map(fn (Collection $term) => $term
                ->groupBy('subject_id')
                ->map(function (Collection $grades) {
                    $scores = $grades->mapWithKeys(fn (Grade $grade) => [$grade->type => $grade->score === null ? null : (float) $grade->score])->all();
                    $final = Grade::finalScore($scores);

                    return [
                        'subject' => $grades->first()->subject?->name ?? 'Tanpa mata pelajaran',
                        'scores' => $scores,
                        'final' => $final,
                        'letter' => Grade::letter($final),
                    ];
                })
                ->sortBy('subject')
                ->values());
    }

    /**
     * Izin satu siswa atau guru, terbaru di atas.
     */
    public function permissionRecords(string $role, int $personId): Builder
    {
        [$table, $key] = $role === 'guru'
            ? ['employee_permissions', 'pegawai_id']
            : ['student_permissions', 'user_id'];

        return $this->db()->table($table)
            ->select('tanggal', 'tanggal_selesai', 'alasan', 'keterangan', 'status')
            ->where($key, $personId)
            ->orderByDesc('tanggal');
    }

    /**
     * ID akun portal (user.user_id) milik siswa dari tabel students.
     * NISN didahulukan supaya sama dengan akun yang dipakai saat login; siswa tanpa NISN memakai peta sinkronisasi.
     */
    public function accountIdForStudent(Student $student): ?int
    {
        $account = filled($student->nisn) ? $this->studentByNisn($student->nisn) : null;

        if ($account) {
            return $account['id'];
        }

        $externalId = ExternalMap::query()
            ->where('entity', 'user')
            ->where('local_type', Student::class)
            ->where('local_id', $student->id)
            ->value('external_id');

        return $externalId === null ? null : (int) $externalId;
    }
}
