<?php

namespace App\Services;

use App\Models\Holiday;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Statistik akademik live dari Digisensi (read-only).
 *
 * Tidak ada data yang disalin ke hub: dashboard selalu membaca sumber asli,
 * sama seperti portal siswa/wali.
 */
class DigisensiAcademic
{
    private const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    private function db()
    {
        return DB::connection('digisensi');
    }

    public function available(): bool
    {
        try {
            $this->db()->table('user')->limit(1)->count();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function normalizeDate(?string $date): string
    {
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            try {
                return Carbon::parse($date)->toDateString();
            } catch (\Throwable) {
                // jatuh ke default
            }
        }

        try {
            $today = Carbon::today()->toDateString();
            $hasToday = $this->db()->table('absen')->where('tanggal', $today)->exists();
            if ($hasToday) {
                return $today;
            }

            $maxDate = $this->db()->table('absen')->max('tanggal');
            if ($maxDate) {
                return Carbon::parse($maxDate)->toDateString();
            }
        } catch (\Throwable) {
        }

        return Carbon::today()->toDateString();
    }

    public function isSchoolDay(string $date): bool
    {
        try {
            $carbon = Carbon::parse($date);

            if ($carbon->isWeekend()) {
                return false;
            }

            if (Holiday::query()->whereDate('date', $carbon->toDateString())->exists()) {
                return false;
            }

            $day = self::DAYS[$carbon->dayOfWeekIso] ?? null;
            if ($day === null) {
                return false;
            }

            return $this->db()->table('jam_sekolah')
                ->where('hari', $day)
                ->whereRaw('LOWER(tipe) = ?', ['siswa'])
                ->whereRaw('UPPER(active) = ?', ['Y'])
                ->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public function summary(?string $date = null): array
    {
        $date = $this->normalizeDate($date);

        $summary = [
            'date' => $date,
            'school_day' => $this->isSchoolDay($date),
            'students' => 0,
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'not_out' => 0,
            'first_in' => null,
            'last_in' => null,
            'by_status' => [],
        ];

        try {
            $row = $this->db()->table('absen')
                ->selectRaw("COUNT(*) AS total, COUNT(DISTINCT user_id) AS present,
                    COALESCE(SUM(CASE WHEN status_masuk IN ('Terlambat','Telat') THEN 1 ELSE 0 END), 0) AS late,
                    COALESCE(SUM(CASE WHEN absen_out IS NULL OR absen_out = '' THEN 1 ELSE 0 END), 0) AS not_out,
                    MIN(NULLIF(absen_in, '')) AS first_in,
                    MAX(NULLIF(absen_in, '')) AS last_in")
                ->where('tanggal', $date)
                ->first();

            $students = \App\Models\Student::count();
            if ($students === 0) {
                $students = (int) $this->db()->table('user')
                    ->where('active', 'Y')
                    ->whereNotNull('kelas')
                    ->where('kelas', '<>', '')
                    ->count();
            }

            $byStatus = $this->db()->table('absen')
                ->select('status_masuk', DB::raw('COUNT(*) AS total'))
                ->where('tanggal', $date)
                ->groupBy('status_masuk')
                ->pluck('total', 'status_masuk')
                ->map(fn ($total) => (int) $total)
                ->all();

            $present = (int) ($row->present ?? 0);

            $summary = array_merge($summary, [
                'students' => $students,
                'present' => $present,
                'late' => (int) ($row->late ?? 0),
                'absent' => max(0, $students - $present),
                'not_out' => (int) ($row->not_out ?? 0),
                'first_in' => $row->first_in ?? null,
                'last_in' => $row->last_in ?? null,
                'by_status' => $byStatus,
            ]);
        } catch (\Throwable) {
            // Kembalikan angka nol bila sumber sedang tidak bisa dibaca.
        }

        return $summary;
    }

    public function trend(int $days = 14): array
    {
        $days = max(3, min(60, $days));

        try {
            $maxDate = $this->db()->table('absen')->max('tanggal');
            $endDate = $maxDate ? Carbon::parse($maxDate)->toDateString() : Carbon::today()->toDateString();
            $since = Carbon::parse($endDate)->subDays($days * 2)->toDateString();

            $rows = $this->db()->table('absen')
                ->selectRaw("tanggal, COUNT(*) AS total, COUNT(DISTINCT user_id) AS present,
                    COALESCE(SUM(CASE WHEN status_masuk IN ('Terlambat','Telat') THEN 1 ELSE 0 END), 0) AS late")
                ->where('tanggal', '>=', $since)
                ->where('tanggal', '<=', $endDate)
                ->groupBy('tanggal')
                ->orderByDesc('tanggal')
                ->limit($days)
                ->get();
        } catch (\Throwable) {
            return [];
        }

        $rows = $rows->reverse()->values();
        $max = max(1, (int) $rows->max('total'));

        return $rows->map(function ($row) use ($max) {
            $total = (int) $row->total;
            $late = (int) $row->late;

            return [
                'date' => (string) $row->tanggal,
                'label' => Carbon::parse($row->tanggal)->translatedFormat('d M'),
                'total' => $total,
                'present' => (int) $row->present,
                'late' => $late,
                'late_pct' => $total > 0 ? (int) round($late / $total * 100) : 0,
                'height' => max(6, (int) round($total / $max * 100)),
            ];
        })->all();
    }

    public function classes(?string $date = null): array
    {
        $date = $this->normalizeDate($date);

        try {
            $present = $this->db()->table('absen as a')
                ->join('user as u', 'u.user_id', '=', 'a.user_id')
                ->selectRaw("u.kelas,
                    COUNT(DISTINCT a.user_id) AS present,
                    COALESCE(SUM(CASE WHEN a.status_masuk IN ('Terlambat','Telat') THEN 1 ELSE 0 END), 0) AS late")
                ->where('a.tanggal', $date)
                ->whereNotNull('u.kelas')
                ->where('u.kelas', '<>', '')
                ->groupBy('u.kelas')
                ->get()
                ->mapWithKeys(fn ($row) => [
                    (string) $row->kelas => [
                        'present' => (int) $row->present,
                        'late' => (int) $row->late,
                    ],
                ])
                ->all();

            $totals = $this->db()->table('user')
                ->selectRaw('kelas, COUNT(*) AS total')
                ->where('active', 'Y')
                ->whereNotNull('kelas')
                ->where('kelas', '<>', '')
                ->groupBy('kelas')
                ->pluck('total', 'kelas')
                ->map(fn ($total) => (int) $total)
                ->all();
        } catch (\Throwable) {
            return [];
        }

        $names = array_unique(array_merge(array_keys($totals), array_keys($present)));
        $result = [];

        foreach ($names as $name) {
            $name = (string) $name;
            $total = $totals[$name] ?? 0;
            $hadir = $present[$name]['present'] ?? 0;
            $late = $present[$name]['late'] ?? 0;

            $result[] = [
                'class' => $name,
                'total' => $total,
                'present' => $hadir,
                'late' => $late,
                'absent' => max(0, $total - $hadir),
                'present_pct' => $total > 0 ? (int) round($hadir / $total * 100) : 0,
                'late_pct' => $total > 0 ? (int) round($late / $total * 100) : 0,
            ];
        }

        usort($result, fn ($a, $b) => strnatcasecmp($a['class'], $b['class']));

        return $result;
    }

    public function watchlist(int $days = 30, ?string $date = null): array
    {
        $date = $this->normalizeDate($date);
        $since = Carbon::parse($date)->subDays(max(7, min(120, $days)))->toDateString();

        $late = [];
        $absentStreak = [];

        try {
            $late = $this->db()->table('absen as a')
                ->join('user as u', 'u.user_id', '=', 'a.user_id')
                ->selectRaw('a.user_id, u.nama_lengkap AS name, u.kelas AS class, COUNT(*) AS late_count')
                ->whereBetween('a.tanggal', [$since, $date])
                ->whereIn('a.status_masuk', ['Terlambat', 'Telat'])
                ->groupBy('a.user_id', 'u.nama_lengkap', 'u.kelas')
                ->orderByDesc('late_count')
                ->limit(8)
                ->get()
                ->map(fn ($row) => [
                    'id' => (int) $row->user_id,
                    'name' => trim((string) $row->name),
                    'class' => (string) $row->class,
                    'count' => (int) $row->late_count,
                ])
                ->all();
        } catch (\Throwable) {
            $late = [];
        }

        try {
            $lastDates = $this->db()->table('absen')
                ->select('tanggal')
                ->distinct()
                ->orderByDesc('tanggal')
                ->limit(3)
                ->pluck('tanggal')
                ->map(fn ($value) => Carbon::parse($value)->toDateString())
                ->all();

            if (count($lastDates) === 3) {
                $presentIds = $this->db()->table('absen')
                    ->select('user_id')
                    ->whereIn('tanggal', $lastDates)
                    ->groupBy('user_id')
                    ->havingRaw('COUNT(DISTINCT tanggal) = ?', [count($lastDates)])
                    ->pluck('user_id')
                    ->all();

                $absentStreak = $this->db()->table('user')
                    ->select('user_id', 'nama_lengkap', 'kelas')
                    ->where('active', 'Y')
                    ->whereNotNull('kelas')
                    ->where('kelas', '<>', '')
                    ->whereNotIn('user_id', $presentIds)
                    ->orderBy('kelas')
                    ->orderBy('nama_lengkap')
                    ->limit(8)
                    ->get()
                    ->map(fn ($row) => [
                        'id' => (int) $row->user_id,
                        'name' => trim((string) $row->nama_lengkap),
                        'class' => (string) $row->kelas,
                    ])
                    ->all();
            }
        } catch (\Throwable) {
            $absentStreak = [];
        }

        return [
            'late' => $late,
            'absent' => $absentStreak,
            'since' => $since,
            'date' => $date,
        ];
    }

    public function events(int $days = 30, ?string $date = null): array
    {
        $date = $this->normalizeDate($date);
        $since = Carbon::parse($date)->subDays(max(7, min(365, $days)))->toDateString();

        $izin = [];
        $violations = 0;

        try {
            $izin = $this->db()->table('izin')
                ->select('alasan', DB::raw('COUNT(*) AS total'))
                ->whereBetween('tanggal', [$since, $date])
                ->groupBy('alasan')
                ->pluck('total', 'alasan')
                ->map(fn ($total) => (int) $total)
                ->all();

            $violations = (int) $this->db()->table('pelanggaran')
                ->whereBetween('tanggal', [$since, $date])
                ->count();
        } catch (\Throwable) {
            // abaikan bila tabel tidak tersedia
        }

        return [
            'izin' => $izin,
            'izin_total' => array_sum($izin),
            'violations' => $violations,
            'days' => max(7, min(365, $days)),
            'since' => $since,
            'date' => $date,
        ];
    }

    public function records(?string $date = null, int $limit = 100): array
    {
        $date = $this->normalizeDate($date);
        try {
            return $this->db()->table('absen as a')
                ->join('user as u', 'u.user_id', '=', 'a.user_id')
                ->select(
                    'a.absen_id',
                    'a.user_id',
                    'a.tanggal',
                    'a.absen_in',
                    'a.absen_out',
                    'a.status_masuk',
                    'a.status_pulang',
                    'a.kehadiran',
                    'a.keterangan',
                    'u.nama_lengkap',
                    'u.kelas',
                    'u.nisn'
                )
                ->where('a.tanggal', $date)
                ->orderByDesc('a.absen_in')
                ->limit($limit)
                ->get()
                ->map(fn ($row) => [
                    'id' => (int) $row->absen_id,
                    'user_id' => (int) $row->user_id,
                    'date' => (string) $row->tanggal,
                    'name' => trim((string) $row->nama_lengkap),
                    'class' => (string) $row->kelas,
                    'nisn' => (string) $row->nisn,
                    'absen_in' => (string) $row->absen_in,
                    'absen_out' => (string) $row->absen_out,
                    'status_masuk' => (string) $row->status_masuk,
                    'status_pulang' => (string) $row->status_pulang,
                    'kehadiran' => (string) $row->kehadiran,
                    'keterangan' => (string) $row->keterangan,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

}
