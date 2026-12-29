<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SchoolLocation;
use App\Models\StudentViolation;
use App\Services\DigisensiPortal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class DashboardController extends Controller
{
    public function __construct(private readonly DigisensiPortal $portal) {}

    private function pegawaiTable(): string
    {
        return Schema::hasTable('absen_pegawai') ? 'absen_pegawai' : 'employee_attendances';
    }

    public function index(Request $request)
    {
        $auth = $request->session()->get('portal.user');

        if (! is_array($auth) || empty($auth['role'])) {
            $request->session()->forget('portal.user');

            return redirect()->route('portal.login');
        }

        if ($auth['role'] === 'guru') {
            $teacher = $this->portal->guruById((int) $auth['id']);
            if (! $teacher) {
                $request->session()->forget('portal.user');

                return redirect()->route('portal.login');
            }

            return view('portal.dashboard', [
                'auth' => $auth,
                'teacher' => $teacher,
                'snapshot' => $this->portal->guruAttendanceSnapshot($teacher),
                'schoolName' => $this->portal->schoolName(),
                'hours' => $this->portal->todayHours('guru'),
            ]);
        }

        if (empty($auth['children'])) {
            $request->session()->forget('portal.user');

            return redirect()->route('portal.login');
        }

        $students = [];

        foreach ($auth['children'] as $nisn) {
            $student = $auth['role'] === 'siswa'
                ? $this->portal->studentByUserId((int) $auth['id'])
                : $this->portal->studentByNisn((string) $nisn);

            if (! $student) {
                continue;
            }

            $students[] = [
                'student' => $student,
                'snapshot' => $this->portal->attendanceSnapshot($student),
            ];
        }

        if ($students === []) {
            $request->session()->forget('portal.user');

            return redirect()->route('portal.login');
        }

        return view('portal.dashboard', [
            'auth' => $auth,
            'students' => $students,
            'schoolName' => $this->portal->schoolName(),
            'hours' => $this->portal->todayHours('siswa'),
        ]);
    }

    public function attendanceForm(Request $request)
    {
        $auth = $request->session()->get('portal.user');
        if (! is_array($auth) || ! in_array($auth['role'], ['siswa', 'guru'], true)) {
            return redirect()->route('portal.dashboard')->with('error', 'Fitur absensi kamera untuk akun siswa dan guru.');
        }

        $today = now()->toDateString();

        if ($auth['role'] === 'guru') {
            $teacher = $this->portal->guruById((int) $auth['id']);
            if (! $teacher) {
                return redirect()->route('portal.dashboard');
            }
            $table = $this->pegawaiTable();
            $todayRecord = DB::table($table)
                ->where('pegawai_id', $teacher['id'])
                ->where('tanggal', $today)
                ->first();
            $alreadyIn = $todayRecord && ! empty($todayRecord->absen_in);
            $alreadyOut = $todayRecord && ! empty($todayRecord->absen_out);

            return view('portal.attendance', [
                'auth' => $auth,
                'teacher' => $teacher,
                'schoolName' => $this->portal->schoolName(),
                'locations' => $this->activeLocations(),
                'alreadyIn' => $alreadyIn,
                'alreadyOut' => $alreadyOut,
                'todayRecord' => $todayRecord,
            ]);
        }

        $student = $this->portal->studentByUserId((int) $auth['id']);
        if (! $student) {
            return redirect()->route('portal.dashboard');
        }

        $todayRecord = DB::table('absen')
            ->where('user_id', $student['id'])
            ->where('tanggal', $today)
            ->first();
        $alreadyIn = $todayRecord && ! empty($todayRecord->absen_in);
        $alreadyOut = $todayRecord && ! empty($todayRecord->absen_out);

        return view('portal.attendance', [
            'auth' => $auth,
            'student' => $student,
            'schoolName' => $this->portal->schoolName(),
            'locations' => $this->activeLocations(),
            'alreadyIn' => $alreadyIn,
            'alreadyOut' => $alreadyOut,
            'todayRecord' => $todayRecord,
        ]);
    }

    public function submitAttendance(Request $request)
    {
        $auth = $request->session()->get('portal.user');
        if (! is_array($auth) || ! in_array($auth['role'], ['siswa', 'guru'], true)) {
            return redirect()->route('portal.dashboard');
        }

        $type = $request->input('type'); // in or out
        $imageData = $request->input('image');
        $lat = $request->input('latitude');
        $lon = $request->input('longitude');

        if (! $imageData) {
            return back()->with('error', 'Foto wajah wajib diambil.');
        }

        if (! $lat || ! $lon) {
            return back()->with('error', 'Koordinat GPS wajib diizinkan.');
        }

        $locations = $this->activeLocations();

        if ($locations->isEmpty()) {
            return back()->with('error', 'Titik lokasi absensi aktif belum diatur. Silakan hubungi admin sekolah.');
        }

        $inside = false;
        $nearest = null;

        foreach ($locations as $location) {
            $distance = $this->calculateDistance((float) $lat, (float) $lon, (float) $location->latitude, (float) $location->longitude);

            if ($nearest === null || $distance < $nearest['distance']) {
                $nearest = ['location' => $location, 'distance' => $distance];
            }

            if ($distance <= (int) $location->radius) {
                $inside = true;
                break;
            }
        }

        if (! $inside && $nearest !== null) {
            return back()->with('error', 'Gagal: Anda berada di luar radius '.$nearest['location']->name
                .' ('.round($nearest['distance']).'m > '.(int) $nearest['location']->radius.'m). Tidak dapat melakukan presensi.');
        }

        // Save image
        $imageParts = explode(';', $imageData);
        $imageTypeAux = explode(':', $imageParts[0]);
        $imageToBase64 = base64_decode(explode(',', $imageParts[1])[1]);
        $prefix = $auth['role'] === 'guru' ? 'absen-guru-' : 'absen-';
        $idVal = $auth['id'];
        $fileName = $prefix.$idVal.'-'.time().'.jpg';

        $uploadPath = public_path('sw-content/absen');
        if (! file_exists($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }
        file_put_contents($uploadPath.'/'.$fileName, $imageToBase64);

        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');
        $mapCoord = ($lat && $lon) ? "{$lat}, {$lon}" : null;

        $table = $this->pegawaiTable();

        if ($auth['role'] === 'guru') {
            $existing = DB::table($table)
                ->where('pegawai_id', $idVal)
                ->where('tanggal', $today)
                ->first();

            if ($type === 'in') {
                if ($existing && $existing->absen_in) {
                    return back()->with('error', 'Anda sudah melakukan absen masuk hari ini.');
                }

                $statusIn = $this->arrivalStatus($auth['role'], $currentTime);

                if ($existing) {
                    DB::table($table)
                        ->where('absen_id', $existing->absen_id)
                        ->update([
                            'absen_in' => $currentTime,
                            'foto_in' => $fileName,
                            'status_masuk' => $statusIn,
                            'map_in' => $mapCoord,
                            'kehadiran' => 'Hadir',
                        ]);
                } else {
                    DB::table($table)->insert([
                        'pegawai_id' => $idVal,
                        'tanggal' => $today,
                        'absen_in' => $currentTime,
                        'foto_in' => $fileName,
                        'status_masuk' => $statusIn,
                        'map_in' => $mapCoord,
                        'kehadiran' => 'Hadir',
                    ]);
                }

                return redirect()->route('portal.dashboard')->with('status', 'Absensi Masuk Pegawai/Guru berhasil dicatat pukul '.$currentTime);
            } else {
                if (! $existing || ! $existing->absen_in) {
                    return back()->with('error', 'Anda belum melakukan absen masuk hari ini.');
                }
                if ($existing->absen_out) {
                    return back()->with('error', 'Anda sudah melakukan absen pulang hari ini.');
                }

                DB::table($table)
                    ->where('absen_id', $existing->absen_id)
                    ->update([
                        'absen_out' => $currentTime,
                        'foto_out' => $fileName,
                        'status_pulang' => 'Pulang',
                        'map_out' => $mapCoord,
                    ]);

                return redirect()->route('portal.dashboard')->with('status', 'Absensi Pulang Pegawai/Guru berhasil dicatat pukul '.$currentTime);
            }
        }

        // Student attendance
        $student = $this->portal->studentByUserId((int) $idVal);
        if (! $student) {
            return redirect()->route('portal.dashboard');
        }

        $existing = DB::table('absen')
            ->where('user_id', $student['id'])
            ->where('tanggal', $today)
            ->first();

        if ($type === 'in') {
            if ($existing && $existing->absen_in) {
                return back()->with('error', 'Anda sudah melakukan absen masuk hari ini.');
            }

            $statusIn = $this->arrivalStatus($auth['role'], $currentTime);

            if ($existing) {
                DB::table('absen')
                    ->where('absen_id', $existing->absen_id)
                    ->update([
                        'absen_in' => $currentTime,
                        'foto_in' => $fileName,
                        'status_masuk' => $statusIn,
                        'map_in' => $mapCoord,
                        'kehadiran' => 'Hadir',
                    ]);
            } else {
                DB::table('absen')->insert([
                    'user_id' => $student['id'],
                    'tanggal' => $today,
                    'absen_in' => $currentTime,
                    'foto_in' => $fileName,
                    'status_masuk' => $statusIn,
                    'map_in' => $mapCoord,
                    'kehadiran' => 'Hadir',
                ]);
            }

            return redirect()->route('portal.dashboard')->with('status', 'Absensi Masuk berhasil dicatat pukul '.$currentTime);
        } else {
            if (! $existing || ! $existing->absen_in) {
                return back()->with('error', 'Anda belum melakukan absen masuk hari ini.');
            }
            if ($existing->absen_out) {
                return back()->with('error', 'Anda sudah melakukan absen pulang hari ini.');
            }

            DB::table('absen')
                ->where('absen_id', $existing->absen_id)
                ->update([
                    'absen_out' => $currentTime,
                    'foto_out' => $fileName,
                    'status_pulang' => 'Pulang',
                    'map_out' => $mapCoord,
                ]);

            return redirect()->route('portal.dashboard')->with('status', 'Absensi Pulang berhasil dicatat pukul '.$currentTime);
        }
    }

    public function rekap(Request $request): View|RedirectResponse
    {
        $auth = $request->session()->get('portal.user');
        $person = $this->portal->personForAccount($auth);

        if (! $person) {
            return redirect()->route('portal.dashboard');
        }

        $filters = Validator::make($request->query(), ['bulan' => ['required', 'date_format:Y-m']])->valid();
        $currentMonth = now()->startOfMonth();
        $month = isset($filters['bulan'])
            ? Carbon::createFromFormat('!Y-m', $filters['bulan'])->min($currentMonth)
            : $currentMonth;
        $statuses = $this->portal->monthlyStatuses($auth['role'], $person['id'], $month);

        return view('portal.rekap', [
            'auth' => $auth,
            'person' => $person,
            'schoolName' => $this->portal->schoolName(),
            'month' => $month,
            'isCurrentMonth' => $month->isSameMonth($currentMonth),
            'statuses' => $statuses,
            'totals' => array_count_values($statuses),
        ]);
    }

    public function riwayat(Request $request): View|RedirectResponse
    {
        $auth = $request->session()->get('portal.user');
        $person = $this->portal->personForAccount($auth);

        if (! $person) {
            return redirect()->route('portal.dashboard');
        }

        $filters = Validator::make($request->query(), [
            'jenis' => ['required', 'in:masuk,pulang'],
            'mode' => ['required', 'in:tanggal,bulan,periode'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'bulan' => ['required', 'date_format:Y-m'],
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d'],
        ])->valid();
        $filters['mode'] ??= 'tanggal';

        $query = $this->portal->attendanceRecords($auth['role'], $person['id']);

        match ($filters['jenis'] ?? null) {
            'masuk' => $query->whereNotNull('absen_in'),
            'pulang' => $query->whereNotNull('absen_out'),
            default => null,
        };

        if ($filters['mode'] === 'tanggal' && isset($filters['tanggal'])) {
            $query->where('tanggal', $filters['tanggal']);
        } elseif ($filters['mode'] === 'bulan' && isset($filters['bulan'])) {
            $month = Carbon::createFromFormat('!Y-m', $filters['bulan']);
            $query->whereBetween('tanggal', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
        } elseif ($filters['mode'] === 'periode') {
            $query->when($filters['dari'] ?? null, fn ($q, $from) => $q->where('tanggal', '>=', $from))
                ->when($filters['sampai'] ?? null, fn ($q, $to) => $q->where('tanggal', '<=', $to));
        }

        return view('portal.riwayat', [
            'auth' => $auth,
            'person' => $person,
            'schoolName' => $this->portal->schoolName(),
            'filters' => $filters,
            'records' => $query->simplePaginate(20)->withQueryString(),
        ]);
    }

    public function izin(Request $request): View|RedirectResponse
    {
        $auth = $request->session()->get('portal.user');
        $person = $this->portal->personForAccount($auth);

        if (! $person) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.izin', [
            'auth' => $auth,
            'person' => $person,
            'schoolName' => $this->portal->schoolName(),
            'permissions' => $this->portal->permissionRecords($auth['role'], $person['id'])->simplePaginate(20),
        ]);
    }

    public function jurnal(Request $request): View|RedirectResponse
    {
        $auth = $request->session()->get('portal.user');

        if ($auth['role'] !== 'guru') {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.jurnal', [
            'auth' => $auth,
            'schoolName' => $this->portal->schoolName(),
            'schedules' => $this->portal->guruSchedule((int) $auth['id']),
        ]);
    }

    public function nilai(Request $request): View|RedirectResponse
    {
        $auth = $request->session()->get('portal.user');
        $student = $auth['role'] === 'siswa' ? $this->portal->personForAccount($auth) : null;

        if (! $student) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.nilai', [
            'auth' => $auth,
            'schoolName' => $this->portal->schoolName(),
            'terms' => $this->portal->studentGrades($student['nisn']),
        ]);
    }

    public function pembayaran(Request $request): View|RedirectResponse
    {
        $auth = $request->session()->get('portal.user');
        $student = $auth['role'] === 'guru' ? null : $this->portal->personForAccount($auth);

        if (! $student) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.pembayaran', [
            'auth' => $auth,
            'person' => $student,
            'schoolName' => $this->portal->schoolName(),
            'payments' => Payment::with('tuitionFee')
                ->where('user_id', $student['id'])
                ->orderByDesc('tanggal')
                ->orderByDesc('pembayaran_id')
                ->simplePaginate(20),
        ]);
    }

    public function pelanggaran(Request $request): View|RedirectResponse
    {
        $auth = $request->session()->get('portal.user');
        $student = $auth['role'] === 'guru' ? null : $this->portal->personForAccount($auth);

        if (! $student) {
            return redirect()->route('portal.dashboard');
        }

        $violations = StudentViolation::query()->where('user_id', $student['id']);

        return view('portal.pelanggaran', [
            'auth' => $auth,
            'person' => $student,
            'schoolName' => $this->portal->schoolName(),
            'totalPoints' => (int) (clone $violations)->sum('bobot'),
            'violationCount' => (clone $violations)->count(),
            'violations' => $violations->with('violationType')
                ->orderByDesc('tanggal')
                ->orderByDesc('pelanggaran_id')
                ->simplePaginate(20),
        ]);
    }

    public function akun(Request $request): View
    {
        $auth = $request->session()->get('portal.user');

        return view('portal.akun', [
            'auth' => $auth,
            'person' => $this->portal->personForAccount($auth),
            'schoolName' => $this->portal->schoolName(),
        ]);
    }

    public function cbt(Request $request): View
    {
        $auth = $request->session()->get('portal.user');

        return view('portal.cbt', ['auth' => $auth, 'schoolName' => $this->portal->schoolName()]);
    }

    /**
     * Hari tanpa jadwal di pengaturan jam sekolah tidak punya batas terlambat.
     */
    private function arrivalStatus(string $role, string $time): string
    {
        return $this->portal->todayHours($role)?->isLate($time) ? 'Terlambat' : 'Tepat Waktu';
    }

    private function activeLocations()
    {
        return SchoolLocation::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $R = 6371000; // meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $R * $c;
    }
}
