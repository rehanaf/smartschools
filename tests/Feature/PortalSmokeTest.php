<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\EmployeePermission;
use App\Models\ExternalMap;
use App\Models\Grade;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\SchoolHour;
use App\Models\SchoolLocation;
use App\Models\Source;
use App\Models\Student;
use App\Models\StudentPermission;
use App\Models\StudentViolation;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\TuitionFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('user')) {
            Schema::create('user', function ($table) {
                $table->id('user_id');
                $table->string('nisn')->nullable();
                $table->string('nama_lengkap')->nullable();
                $table->string('kelas')->nullable();
                $table->string('active')->default('Y');
            });
        }
        if (! Schema::hasTable('pegawai')) {
            Schema::create('pegawai', function ($table) {
                $table->id('pegawai_id');
                $table->string('nip')->nullable();
                $table->string('nama_lengkap')->nullable();
                $table->string('jabatan')->nullable();
                $table->string('active')->default('Y');
                $table->string('password')->nullable();
            });
        }
        if (! Schema::hasTable('absen_pegawai')) {
            Schema::create('absen_pegawai', function ($table) {
                $table->id('absen_id');
                $table->unsignedBigInteger('pegawai_id');
                $table->date('tanggal')->nullable();
                $table->string('absen_in')->nullable();
                $table->string('absen_out')->nullable();
                $table->string('status_masuk')->nullable();
                $table->string('status_pulang')->nullable();
                $table->string('kehadiran')->nullable();
                $table->string('map_in')->nullable();
                $table->string('map_out')->nullable();
                $table->string('foto_in')->nullable();
                $table->string('foto_out')->nullable();
            });
        }

        SchoolLocation::create([
            'name' => 'SMAN 7 Cirebon',
            'address' => 'Cirebon',
            'latitude' => -6.7591539,
            'longitude' => 108.5156956,
            'radius' => 100,
            'is_active' => true,
        ]);

        DB::table('user')->insertOrIgnore([
            'user_id' => 897,
            'nisn' => '0000000001',
            'nama_lengkap' => 'SISWA SATU',
            'kelas' => 'X-1',
            'active' => 'Y',
        ]);
        DB::table('user')->insertOrIgnore([
            'user_id' => 898,
            'nisn' => '0000000002',
            'nama_lengkap' => 'SISWA DUA',
            'kelas' => 'X-1',
            'active' => 'Y',
        ]);
    }

    public function test_login_page_renders_for_siswa_and_wali(): void
    {
        $this->get('/portal/masuk')
            ->assertOk()
            ->assertSee('Masuk Portal')
            ->assertSee('NISN');

        $this->get('/portal/masuk?role=wali')
            ->assertOk()
            ->assertSee('Email wali murid');

        $this->get('/portal/masuk?role=guru')
            ->assertOk()
            ->assertSee('NIP');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/portal')->assertRedirect('/portal/masuk');
        $this->get('/')->assertOk()->assertSee('Portal Siswa');
    }

    public function test_login_rejects_unknown_account(): void
    {
        $this->from('/portal/masuk')
            ->post('/portal/masuk', [
                'role' => 'siswa',
                'identifier' => '0000000000',
                'password' => 'salah',
            ])
            ->assertRedirect('/portal/masuk')
            ->assertSessionHasErrors('identifier');
    }

    public function test_student_dashboard_renders_live_attendance(): void
    {
        $response = $this->withSession([
            'portal.user' => [
                'role' => 'siswa',
                'id' => 897,
                'name' => 'SISWA SATU',
                'identifier' => '0000000001',
                'class' => 'X-1',
                'children' => ['0000000001'],
            ],
        ])->get('/portal');

        $response->assertOk()
            ->assertSee('SISWA SATU')
            ->assertSee('Riwayat Kehadiran Terbaru')
            ->assertSee('Rekap');
    }

    public function test_wali_dashboard_renders_child_attendance(): void
    {
        $response = $this->withSession([
            'portal.user' => [
                'role' => 'wali',
                'id' => 58,
                'name' => 'Nama Wali',
                'identifier' => 'wali@example.test',
                'class' => null,
                'children' => ['0000000002'],
            ],
        ])->get('/portal');

        $response->assertOk()
            ->assertSee('SISWA DUA')
            ->assertSee('Portal Wali Murid');
    }

    public function test_teacher_dashboard_renders_attendance(): void
    {
        DB::table('pegawai')->insertOrIgnore([
            'pegawai_id' => 99,
            'nip' => '198501012010011001',
            'nama_lengkap' => 'Guru Teladan, S.Pd.',
            'jabatan' => 'Guru Mata Pelajaran',
            'active' => 'Y',
        ]);

        $response = $this->withSession([
            'portal.user' => [
                'role' => 'guru',
                'id' => 99,
                'name' => 'Guru Teladan, S.Pd.',
                'identifier' => '198501012010011001',
                'jabatan' => 'Guru Mata Pelajaran',
                'children' => [],
            ],
        ])->get('/portal');

        $response->assertOk()
            ->assertSee('Guru Teladan, S.Pd.')
            ->assertSee('Portal Guru');
    }

    public function test_teacher_attendance_submission(): void
    {
        DB::table('pegawai')->insertOrIgnore([
            'pegawai_id' => 99,
            'nip' => '198501012010011001',
            'nama_lengkap' => 'Guru Teladan, S.Pd.',
            'jabatan' => 'Guru Mata Pelajaran',
            'active' => 'Y',
        ]);

        $response = $this->withSession([
            'portal.user' => [
                'role' => 'guru',
                'id' => 99,
                'name' => 'Guru Teladan, S.Pd.',
                'identifier' => '198501012010011001',
                'jabatan' => 'Guru Mata Pelajaran',
                'children' => [],
            ],
        ])->post('/portal/absen', [
            'type' => 'in',
            'image' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
            'latitude' => -6.7591539,
            'longitude' => 108.5156956,
        ]);

        $response->assertRedirect('/portal');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('absen_pegawai', [
            'pegawai_id' => 99,
            'kehadiran' => 'Hadir',
        ]);
    }

    public function test_attendance_submission_rejects_out_of_radius(): void
    {
        $response = $this->withSession([
            'portal.user' => [
                'role' => 'siswa',
                'id' => 897,
                'name' => 'SISWA SATU',
                'identifier' => '0000000001',
                'class' => 'X-1',
                'children' => ['0000000001'],
            ],
        ])->from('/portal/absen')->post('/portal/absen', [
            'type' => 'in',
            'image' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
            'latitude' => -6.200000, // Jakarta (far outside 75m)
            'longitude' => 106.816666,
        ]);

        $response->assertRedirect('/portal/absen');
        $response->assertSessionHas('error');
    }

    public function test_attendance_submission_accepts_within_radius(): void
    {
        $response = $this->withSession([
            'portal.user' => [
                'role' => 'siswa',
                'id' => 897,
                'name' => 'SISWA SATU',
                'identifier' => '0000000001',
                'class' => 'X-1',
                'children' => ['0000000001'],
            ],
        ])->post('/portal/absen', [
            'type' => 'in',
            'image' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
            'latitude' => -6.7591539, // Titik lokasi aktif di database
            'longitude' => 108.5156956,
        ]);

        $response->assertRedirect('/portal');
        $response->assertSessionHas('status');
    }

    public function test_attendance_uses_active_location_and_radius_from_database(): void
    {
        $session = [
            'portal.user' => [
                'role' => 'siswa',
                'id' => 897,
                'name' => 'SISWA SATU',
                'identifier' => '0000000001',
                'class' => 'X-1',
                'children' => ['0000000001'],
            ],
        ];

        // Radius 100 m dari titik aktif: ~80 m masih diterima.
        $near = $this->withSession($session)->post('/portal/absen', [
            'type' => 'in',
            'image' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
            'latitude' => -6.7591539 + 0.00072,
            'longitude' => 108.5156956,
        ]);
        $near->assertRedirect('/portal');
        $near->assertSessionHas('status');

        // Ubah ke titik lokasi baru dengan radius 20 m: koordinat lama ditolak.
        SchoolLocation::query()->update([
            'name' => 'Lokasi Baru',
            'latitude' => -6.7000000,
            'longitude' => 108.5000000,
            'radius' => 20,
        ]);

        $old = $this->withSession($session)->from('/portal/absen')->post('/portal/absen', [
            'type' => 'out',
            'image' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
            'latitude' => -6.7591539,
            'longitude' => 108.5156956,
        ]);
        $old->assertRedirect('/portal/absen');
        $old->assertSessionHas('error');

        // Form absensi menampilkan titik & radius dari database, bukan hardcode.
        $this->withSession($session)
            ->get('/portal/absen')
            ->assertOk()
            ->assertSee('Lokasi Baru')
            ->assertSee('20 meter')
            ->assertSee('const locations = [', false);
    }

    public function test_attendance_is_rejected_when_no_active_location_exists(): void
    {
        SchoolLocation::query()->update(['is_active' => false]);

        $response = $this->withSession([
            'portal.user' => [
                'role' => 'siswa',
                'id' => 897,
                'name' => 'SISWA SATU',
                'identifier' => '0000000001',
                'class' => 'X-1',
                'children' => ['0000000001'],
            ],
        ])->from('/portal/absen')->post('/portal/absen', [
            'type' => 'in',
            'image' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
            'latitude' => -6.7591539,
            'longitude' => 108.5156956,
        ]);

        $response->assertRedirect('/portal/absen');
        $response->assertSessionHas('error');
    }

    public function test_service_pages_render_successfully(): void
    {
        DB::table('pegawai')->insertOrIgnore([
            'pegawai_id' => 99,
            'nip' => '198501012010011001',
            'nama_lengkap' => 'Guru Teladan, S.Pd.',
            'jabatan' => 'Guru Mata Pelajaran',
            'active' => 'Y',
        ]);

        $session = [
            'portal.user' => [
                'role' => 'guru',
                'id' => 99,
                'name' => 'Guru Teladan, S.Pd.',
                'identifier' => '198501012010011001',
                'jabatan' => 'Guru Mata Pelajaran',
                'children' => [],
            ],
        ];

        $this->withSession($session)->get('/portal/rekap')->assertOk();
        $this->withSession($session)->get('/portal/izin')->assertOk();
        $this->withSession($session)->get('/portal/jurnal')->assertOk();
        $this->withSession($session)->get('/portal/nilai')->assertRedirect('/portal');
        $this->withSession($session)->get('/portal/akun')->assertOk();
        $this->withSession($session)->get('/portal/cbt')->assertOk();
    }

    public function test_guardian_recap_shows_own_child_not_student_with_same_id(): void
    {
        DB::table('user')->insert([
            'user_id' => 58,
            'nisn' => '1111111111',
            'nama_lengkap' => 'ANAK ORANG LAIN',
            'kelas' => 'X-2',
            'active' => 'Y',
        ]);

        $session = ['portal.user' => [
            'role' => 'wali',
            'id' => 58,
            'name' => 'Nama Wali',
            'identifier' => 'wali@example.test',
            'class' => null,
            'children' => ['0000000002'],
        ]];

        foreach (['/portal/rekap', '/portal/riwayat', '/portal/akun'] as $url) {
            $this->withSession($session)->get($url)
                ->assertOk()
                ->assertSee('SISWA DUA')
                ->assertDontSee('ANAK ORANG LAIN');
        }
    }

    public function test_history_filters_by_type_and_month(): void
    {
        DB::table('absen')->insert([
            ['user_id' => 897, 'tanggal' => '2026-07-14', 'absen_in' => '06:21:00', 'absen_out' => '15:02:00', 'status_masuk' => 'Tepat Waktu'],
            ['user_id' => 897, 'tanggal' => '2026-08-03', 'absen_in' => '07:44:00', 'absen_out' => null, 'status_masuk' => 'Terlambat'],
            ['user_id' => 898, 'tanggal' => '2026-07-14', 'absen_in' => '05:55:00', 'absen_out' => null, 'status_masuk' => 'Tepat Waktu'],
        ]);
        $session = ['portal.user' => [
            'role' => 'siswa',
            'id' => 897,
            'name' => 'SISWA SATU',
            'identifier' => '0000000001',
            'class' => 'X-1',
            'children' => ['0000000001'],
        ]];

        $this->withSession($session)->get('/portal/riwayat')
            ->assertSee('06:21')->assertSee('15:02')->assertSee('07:44')->assertDontSee('05:55');
        $this->withSession($session)->get('/portal/riwayat?mode=bulan&bulan=2026-07&jenis=masuk')
            ->assertSee('06:21')->assertDontSee('15:02')->assertDontSee('07:44');
        $this->withSession($session)->get('/portal/riwayat?mode=xx&bulan[]=1&tanggal=abc')
            ->assertOk()->assertSee('06:21');
        $this->withSession($session)->get('/portal/rekap?bulan=2026-08')
            ->assertOk()->assertSee('Agustus 2026')->assertSee('title="Terlambat"', false);
    }

    public function test_student_cannot_delete_own_attendance(): void
    {
        DB::table('absen')->insert([
            'user_id' => 897,
            'tanggal' => now()->toDateString(),
            'absen_in' => '07:44:00',
            'status_masuk' => 'Terlambat',
        ]);

        $this->withSession(['portal.user' => [
            'role' => 'siswa',
            'id' => 897,
            'name' => 'SISWA SATU',
            'identifier' => '0000000001',
            'class' => 'X-1',
            'children' => ['0000000001'],
        ]])->post('/portal/absen/reset')->assertNotFound();

        $this->assertDatabaseHas('absen', ['user_id' => 897, 'absen_in' => '07:44:00']);
    }

    public function test_student_sees_grades_entered_in_admin_report_card(): void
    {
        $student = Student::create(['nisn' => '0000000001', 'full_name' => 'SISWA SATU']);
        $other = Student::create(['nisn' => '0000000002', 'full_name' => 'SISWA DUA']);
        $subject = Subject::create(['code' => 'BINDO', 'name' => 'Bahasa Indonesia']);
        $otherSubject = Subject::create(['code' => 'FIS', 'name' => 'Fisika']);
        $term = ['academic_year' => '2026/2027', 'semester' => 'Ganjil', 'max_score' => 100];

        Grade::create([...$term, 'student_id' => $student->id, 'subject_id' => $subject->id, 'type' => 'tugas', 'score' => 90]);
        Grade::create([...$term, 'student_id' => $student->id, 'subject_id' => $subject->id, 'type' => 'uts', 'score' => 75]);
        Grade::create([...$term, 'student_id' => $other->id, 'subject_id' => $otherSubject->id, 'type' => 'uts', 'score' => 61]);

        $this->withSession($this->studentSession())->get('/portal/nilai')
            ->assertOk()
            ->assertSee('Semester Ganjil 2026/2027')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('82,5')
            ->assertDontSee('Fisika');
    }

    public function test_student_permission_from_admin_reaches_the_right_portal_account(): void
    {
        $class = SchoolClass::create(['name' => 'X-1', 'level' => 'X', 'is_active' => true]);
        $student = Student::forceCreate(['id' => 898, 'nisn' => '0000000001', 'full_name' => 'SISWA SATU', 'class_id' => $class->id]);
        $this->mapAccount('897', $student);

        $this->actingAs(User::factory()->create())
            ->post('/admin/izin/siswa', $this->permissionForm(['user_id' => $student->id]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_permissions', ['user_id' => 897, 'nama_lengkap' => 'SISWA SATU']);
        $this->assertSame('X-1', StudentPermission::with('student.schoolClass')->sole()->student->schoolClass->name);

        $this->withSession($this->studentSession())->get('/portal/izin')->assertOk()->assertSee('Acara keluarga');

        $otherStudent = ['portal.user' => [...$this->studentSession()['portal.user'], 'id' => 898, 'name' => 'SISWA DUA']];
        $this->withSession($otherStudent)->get('/portal/izin')->assertOk()->assertDontSee('Acara keluarga');
    }

    public function test_student_permission_without_nisn_uses_sync_map_or_is_rejected(): void
    {
        $mapped = Student::create(['full_name' => 'TANPA NISN']);
        $unknown = Student::create(['full_name' => 'TANPA AKUN']);
        $this->mapAccount('898', $mapped);
        $this->actingAs(User::factory()->create());

        $this->post('/admin/izin/siswa', $this->permissionForm(['user_id' => $mapped->id]))->assertSessionHasNoErrors();
        $this->post('/admin/izin/siswa', $this->permissionForm(['user_id' => $unknown->id]))->assertSessionHasErrors('user_id');

        $this->assertSame([898], StudentPermission::pluck('user_id')->all());
    }

    public function test_employee_permission_from_admin_reaches_teacher_portal(): void
    {
        DB::table('pegawai')->insert(['pegawai_id' => 99, 'nip' => '1985', 'nama_lengkap' => 'Guru Teladan, S.Pd.']);

        $this->actingAs(User::factory()->create())
            ->post('/admin/izin/pegawai', $this->permissionForm(['pegawai_id' => 99]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employee_permissions', ['pegawai_id' => 99, 'nama_lengkap' => 'Guru Teladan, S.Pd.']);
        $this->withSession(['portal.user' => ['role' => 'guru', 'id' => 99, 'name' => 'Guru Teladan, S.Pd.', 'identifier' => '1985', 'children' => []]])
            ->get('/portal/izin')->assertOk()->assertSee('Acara keluarga');
    }

    /**
     * Senin 2026-08-03, Kamis 2026-08-06, Jumat 2026-08-07.
     */
    #[DataProvider('arrivalTimes')]
    public function test_arrival_status_follows_school_hours(string $role, string $arrival, string $expected): void
    {
        SchoolHour::insert([
            ['type' => 'siswa', 'day' => 'Senin', 'check_in' => '06:30:00', 'late_after' => '06:30:00', 'is_active' => true],
            ['type' => 'siswa', 'day' => 'Kamis', 'check_in' => '06:30:00', 'late_after' => '06:30:00', 'is_active' => false],
            ['type' => 'guru', 'day' => 'Senin', 'check_in' => '07:30:00', 'late_after' => '08:00:00', 'is_active' => true],
            ['type' => 'guru', 'day' => 'Jumat', 'check_in' => '07:00:00', 'late_after' => null, 'is_active' => true],
        ]);
        DB::table('pegawai')->insert(['pegawai_id' => 99, 'nip' => '1985', 'nama_lengkap' => 'Guru Teladan, S.Pd.']);
        $this->travelTo($arrival);

        $session = $role === 'siswa'
            ? $this->studentSession()
            : ['portal.user' => ['role' => 'guru', 'id' => 99, 'name' => 'Guru Teladan, S.Pd.', 'identifier' => '1985', 'children' => []]];

        $this->withSession($session)->post('/portal/absen', [
            'type' => 'in',
            'image' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD...',
            'latitude' => -6.7591539,
            'longitude' => 108.5156956,
        ])->assertRedirect('/portal');

        $this->assertDatabaseHas($role === 'siswa' ? 'absen' : 'absen_pegawai', ['status_masuk' => $expected]);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function arrivalTimes(): array
    {
        return [
            'siswa tepat di batas' => ['siswa', '2026-08-03 06:30:00', 'Tepat Waktu'],
            'siswa lewat batas' => ['siswa', '2026-08-03 07:00:00', 'Terlambat'],
            'siswa di hari nonaktif' => ['siswa', '2026-08-06 09:00:00', 'Tepat Waktu'],
            'guru sebelum batas' => ['guru', '2026-08-03 07:45:00', 'Tepat Waktu'],
            'guru lewat batas' => ['guru', '2026-08-03 08:00:01', 'Terlambat'],
            'guru tanpa batas memakai jam masuk' => ['guru', '2026-08-07 07:10:00', 'Terlambat'],
            'guru tanpa jadwal' => ['guru', '2026-08-06 09:00:00', 'Tepat Waktu'],
        ];
    }

    public function test_payments_and_violations_are_visible_only_to_the_student_and_guardian(): void
    {
        $fee = TuitionFee::create(['tahun_ajaran' => '2026/2027', 'nama_tagihan' => 'SPP', 'nominal' => 500000, 'status' => 'Y']);
        $payment = ['master_spp_id' => $fee->master_spp_id, 'bulan' => 7, 'tanggal' => '2026-07-10', 'time' => '08:00:00', 'status' => 'Lunas'];
        Payment::create([...$payment, 'user_id' => 898, 'nominal' => 350000]);
        Payment::create([...$payment, 'user_id' => 897, 'nominal' => 111000]);
        $violation = ['tanggal' => '2026-08-03', 'time' => '08:00:00', 'jenis_pelanggaran' => 1];
        StudentViolation::create([...$violation, 'user_id' => 898, 'violation_types' => 'Seragam tidak lengkap', 'bobot' => 10]);
        StudentViolation::create([...$violation, 'user_id' => 898, 'violation_types' => 'Terlambat', 'bobot' => 5]);
        StudentViolation::create([...$violation, 'user_id' => 897, 'violation_types' => 'Milik siswa lain', 'bobot' => 50]);

        $student = ['role' => 'siswa', 'id' => 898, 'name' => 'SISWA DUA', 'identifier' => '0000000002', 'class' => 'X-1', 'children' => ['0000000002']];
        // ID wali sengaja sama dengan ID siswa lain.
        $guardian = ['role' => 'wali', 'id' => 897, 'name' => 'Nama Wali', 'identifier' => 'wali@example.test', 'class' => null, 'children' => ['0000000002']];

        foreach ([$student, $guardian] as $account) {
            $this->withSession(['portal.user' => $account]);
            $this->get('/portal/pembayaran')->assertOk()
                ->assertSee('Rp350.000')->assertSee('Juli')->assertDontSee('111.000');
            $this->get('/portal/pelanggaran')->assertOk()
                ->assertSee('Seragam tidak lengkap')->assertViewHas('totalPoints', 15)->assertDontSee('Milik siswa lain');
        }

        $this->withSession(['portal.user' => ['role' => 'guru', 'id' => 898, 'name' => 'Guru', 'identifier' => '1985', 'children' => []]]);
        $this->get('/portal/pembayaran')->assertRedirect('/portal');
        $this->get('/portal/pelanggaran')->assertRedirect('/portal');
    }

    /**
     * @param  array<string, mixed>  $account
     */
    #[DataProvider('permissionApplicants')]
    public function test_portal_accounts_can_request_permission_for_admin_approval(array $account, string $kind, int $ownerId, string $reason): void
    {
        Storage::fake('local');
        DB::table('pegawai')->insert(['pegawai_id' => 99, 'nip' => '1985', 'nama_lengkap' => 'Guru Teladan, S.Pd.']);
        $this->travelTo('2026-08-03 07:00:00');
        $this->withSession(['portal.user' => $account]);

        $this->get('/portal/izin/baru')->assertOk()->assertSee('value="'.$reason.'"', false);
        $this->post('/portal/izin', [
            'alasan' => $reason,
            'tanggal' => '2026-08-03',
            'tanggal_selesai' => '2026-08-04',
            'keterangan' => 'Keperluan keluarga',
            'surat' => UploadedFile::fake()->image('surat.jpg'),
            'status' => 'Y',
            'user_id' => 1,
            'pegawai_id' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect('/portal/izin');

        $permission = $kind === 'pegawai' ? EmployeePermission::sole() : StudentPermission::sole();
        $this->assertSame($ownerId, (int) ($kind === 'pegawai' ? $permission->pegawai_id : $permission->user_id));
        $this->assertSame('PENDING', $permission->status);
        $this->get('/portal/izin')->assertOk()->assertSee('Menunggu');

        $attachmentUrl = "/admin/izin/{$kind}/{$permission->izin_id}/surat";
        $this->get($attachmentUrl)->assertRedirect('/admin/masuk');

        $this->actingAs(User::factory()->create());
        $this->get("/admin/izin/{$kind}?status=PENDING")->assertOk()->assertSee('Keperluan keluarga')->assertSee($attachmentUrl, false);
        $this->get($attachmentUrl)->assertOk();
        $this->put("/admin/izin/{$kind}/{$permission->izin_id}", ['status' => 'Y'])->assertSessionHasNoErrors();
        $this->get('/portal/izin')->assertOk()->assertSee('Disetujui');

        $this->delete("/admin/izin/{$kind}/{$permission->izin_id}");
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, int, string}>
     */
    public static function permissionApplicants(): array
    {
        return [
            'siswa' => [['role' => 'siswa', 'id' => 897, 'name' => 'SISWA SATU', 'identifier' => '0000000001', 'class' => 'X-1', 'children' => ['0000000001']], 'siswa', 897, 'Dispen'],
            // ID wali sengaja sama dengan ID siswa lain.
            'wali' => [['role' => 'wali', 'id' => 897, 'name' => 'Nama Wali', 'identifier' => 'wali@example.test', 'class' => null, 'children' => ['0000000002']], 'siswa', 898, 'Sakit'],
            'guru' => [['role' => 'guru', 'id' => 99, 'name' => 'Guru Teladan, S.Pd.', 'identifier' => '1985', 'children' => []], 'pegawai', 99, 'Dinas Luar'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalidPermissionRequests')]
    public function test_invalid_permission_request_is_rejected(array $changes, string $field): void
    {
        $this->travelTo('2026-08-03 07:00:00');
        StudentPermission::create([...$this->permissionForm(['user_id' => 897]), 'tanggal' => '2026-08-10', 'tanggal_selesai' => '2026-08-12', 'date' => '2026-08-01', 'time' => '07:00:00']);

        if ($field === 'surat') {
            $changes['surat'] = UploadedFile::fake()->create(...$changes['surat']);
        }

        $this->withSession($this->studentSession())
            ->post('/portal/izin', ['alasan' => 'Sakit', 'tanggal' => '2026-08-03', 'tanggal_selesai' => '2026-08-03', 'keterangan' => 'Demam', ...$changes])
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('student_permissions', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPermissionRequests(): array
    {
        return [
            'jenis khusus guru' => [['alasan' => 'Cuti'], 'alasan'],
            'terlalu lama berlalu' => [['tanggal' => '2026-07-26'], 'tanggal'],
            'selesai sebelum mulai' => [['tanggal_selesai' => '2026-08-02'], 'tanggal_selesai'],
            'bertabrakan dengan izin lain' => [['tanggal' => '2026-08-12', 'tanggal_selesai' => '2026-08-13'], 'tanggal'],
            'surat bukan foto atau pdf' => [['surat' => ['surat.html', 5, 'text/html']], 'surat'],
            'surat terlalu besar' => [['surat' => ['surat.pdf', 2049, 'application/pdf']], 'surat'],
        ];
    }

    public function test_teacher_sees_only_own_active_schedule_from_admin(): void
    {
        $class = SchoolClass::create(['name' => 'X-6', 'is_active' => true]);
        $activeYear = AcademicYear::create(['name' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true]);
        $oldYear = AcademicYear::create(['name' => '2025/2026', 'semester' => 'Genap', 'is_active' => false]);
        $schedule = function (string $subject, array $changes = []) use ($class): array {
            return ['class_id' => $class->id, 'subject_id' => Subject::create(['name' => $subject])->id, 'employee_id' => 99, 'day' => 'Senin', 'start_time' => '07:00', 'end_time' => '08:00', 'is_active' => true, ...$changes];
        };

        $this->actingAs(User::factory()->create());
        DB::table('pegawai')->insert(['pegawai_id' => 99, 'nip' => '1985', 'nama_lengkap' => 'Guru Teladan, S.Pd.']);
        $this->post('/admin/jadwal', $schedule('Biologi', ['academic_year_id' => $activeYear->id, 'room' => 'R-6']))->assertSessionHasNoErrors();
        TeachingSchedule::create($schedule('Fisika', ['day' => 'Selasa']));
        TeachingSchedule::create($schedule('Mapel nonaktif', ['is_active' => false]));
        TeachingSchedule::create($schedule('Mapel tahun lalu', ['academic_year_id' => $oldYear->id]));
        TeachingSchedule::create($schedule('Mapel guru lain', ['employee_id' => 100]));

        $this->withSession(['portal.user' => ['role' => 'guru', 'id' => 99, 'name' => 'Guru Teladan, S.Pd.', 'identifier' => '1985', 'children' => []]])
            ->get('/portal/jurnal')->assertOk()
            ->assertSeeInOrder(['Senin', '07:00–08:00', 'Biologi', 'Kelas X-6', 'Ruang R-6', 'Selasa', 'Fisika'])
            ->assertDontSee('Mapel nonaktif')->assertDontSee('Mapel tahun lalu')->assertDontSee('Mapel guru lain');
    }

    private function mapAccount(string $accountId, Student $student): void
    {
        $source = Source::firstOrCreate(['code' => 'digisensi'], ['name' => 'Digisensi', 'type' => 'database']);

        ExternalMap::create([
            'source_id' => $source->id,
            'entity' => 'user',
            'external_id' => $accountId,
            'local_type' => Student::class,
            'local_id' => $student->id,
        ]);
    }

    /**
     * @param  array<string, int>  $person
     * @return array<string, mixed>
     */
    private function permissionForm(array $person): array
    {
        return [
            ...$person,
            'tanggal' => '2026-08-03',
            'tanggal_selesai' => '2026-08-04',
            'alasan' => 'Izin',
            'keterangan' => 'Acara keluarga',
            'status' => 'Y',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function studentSession(): array
    {
        return ['portal.user' => [
            'role' => 'siswa',
            'id' => 897,
            'name' => 'SISWA SATU',
            'identifier' => '0000000001',
            'class' => 'X-1',
            'children' => ['0000000001'],
        ]];
    }
}
