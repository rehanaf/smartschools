<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ExternalMap;
use App\Models\SchoolClass;
use App\Models\Source;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TuitionFee;
use App\Models\User;
use App\Models\ViolationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/masuk');
        $this->get('/admin/siswa')->assertRedirect('/admin/masuk');
        $this->get('/admin/pengguna')->assertRedirect('/admin/masuk');
    }

    public function test_login_page_and_font_assets(): void
    {
        $this->get('/admin/masuk')
            ->assertOk()
            ->assertSee('Masuk Admin')
            ->assertSee('assets/fonts.css', false)
            ->assertSee('assets/admin.css', false);

        $this->get('/')->assertOk()->assertSee('assets/fonts.css', false);
        $this->get('/portal/masuk')->assertOk()->assertSee('assets/fonts.css', false);

        $this->assertFileExists(public_path('assets/fonts.css'));
        $this->assertFileExists(public_path('assets/fonts/plus-jakarta-sans/plus-jakarta-sans-latin-wght-normal.woff2'));

        $this->assertStringContainsString('Plus Jakarta Sans', file_get_contents(public_path('assets/fonts.css')));
        $this->assertStringContainsString('Plus Jakarta Sans', file_get_contents(public_path('assets/admin.css')));
        $this->assertStringContainsString('Plus Jakarta Sans', file_get_contents(public_path('assets/home.css')));
        $this->assertStringContainsString('Plus Jakarta Sans', file_get_contents(public_path('assets/portal-app.css')));
    }

    public function test_admin_can_login_and_see_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'ops@example.test',
            'password' => 'rahasia123',
        ]);

        $this->post('/admin/masuk', [
            'email' => 'ops@example.test',
            'password' => 'rahasia123',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Master Data')
            ->assertSee('Titik Lokasi')
            ->assertSee('Jam Sekolah')
            ->assertSee('Hari Libur')
            ->assertSee('Siswa');
    }

    public function test_login_rejects_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'ops@example.test',
            'password' => 'rahasia123',
        ]);

        $this->from('/admin/masuk')
            ->post('/admin/masuk', [
                'email' => 'ops@example.test',
                'password' => 'salah',
            ])
            ->assertRedirect('/admin/masuk')
            ->assertSessionHasErrors('email');
    }

    public function test_students_page_can_search_and_update(): void
    {
        $user = User::factory()->create();
        $class = SchoolClass::create(['name' => 'X-1', 'level' => 'X', 'is_active' => true]);
        $student = Student::create([
            'nisn' => '0012345678',
            'full_name' => 'Budi Santoso',
            'class_id' => $class->id,
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get('/admin/siswa?q=Budi')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('X-1')
            ->assertSee('Export')
            ->assertSee('/admin/siswa/export', false);

        $this->actingAs($user)
            ->get("/admin/siswa/{$student->id}/ubah")
            ->assertOk()
            ->assertSee('Ubah Data Siswa');

        $this->actingAs($user)
            ->put("/admin/siswa/{$student->id}", [
                'full_name' => 'Budi Santoso Baru',
                'nisn' => '0012345678',
                'class_id' => $class->id,
                'status' => 'active',
            ])
            ->assertRedirect("/admin/siswa/{$student->id}/ubah");

        $this->assertSame('Budi Santoso Baru', $student->fresh()->full_name);
    }

    public function test_classes_and_users_crud_pages_render(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/kelas')->assertOk()->assertSee('Data Kelas');
        $this->actingAs($user)->get('/admin/kelas/baru')->assertOk()->assertSee('Tambah Kelas');
        $this->actingAs($user)->get('/admin/pegawai')->assertOk()->assertSee('Data Pegawai');
        $this->actingAs($user)->get('/admin/sumber')->assertOk()->assertSee('Sumber Data');
        $this->actingAs($user)->get('/admin/log-sinkron')->assertOk()->assertSee('Log Sinkronisasi');
        $this->actingAs($user)->get('/admin/pengguna')->assertOk()->assertSee('Pengguna Admin');
    }

    public function test_employee_can_be_managed_and_assigned_as_homeroom_teacher(): void
    {
        $this->actingAs(User::factory()->create());
        $form = ['nip' => '1985', 'nama_lengkap' => 'Nama Guru', 'jenis_kelamin' => 'Perempuan', 'email' => 'guru@example.com', 'telp' => '0812', 'jabatan' => 'guru', 'active' => 'Y'];

        $this->post('/admin/pegawai', $form)->assertSessionHasNoErrors()->assertRedirect('/admin/pegawai');
        $employee = Employee::sole();
        $this->get("/admin/pegawai/{$employee->pegawai_id}/ubah")->assertOk()->assertSee('value="Nama Guru"', false);

        $this->put("/admin/pegawai/{$employee->pegawai_id}", [...$form, 'nama_lengkap' => 'Nama Guru Baru', 'active' => 'N'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', ['pegawai_id' => $employee->pegawai_id, 'nama_lengkap' => 'Nama Guru Baru', 'active' => 'N']);
        $this->get('/admin/pegawai?status=inactive')->assertOk()->assertSee('Nama Guru Baru');
        $this->get('/admin/pegawai?status=active')->assertOk()->assertDontSee('Nama Guru Baru');
        $this->post('/admin/pegawai', $form)->assertSessionHasErrors('nip');

        $this->post('/admin/kelas', ['name' => 'X-1', 'homeroom_employee_id' => $employee->pegawai_id, 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->get('/admin/kelas')->assertOk()->assertSee('Nama Guru Baru');
    }

    public function test_admin_cannot_delete_self(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete("/admin/pengguna/{$user->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_source_update_parses_json_config(): void
    {
        $user = User::factory()->create();
        $source = Source::create([
            'code' => 'digisensi',
            'name' => 'Digisensi',
            'type' => 'sis',
            'base_url' => 'https://example.test',
            'is_active' => true,
            'config' => ['api_token' => 'lama'],
        ]);

        $this->actingAs($user)
            ->put("/admin/sumber/{$source->id}", [
                'code' => 'digisensi',
                'name' => 'Digisensi Baru',
                'type' => 'sis',
                'base_url' => 'https://example.test',
                'is_active' => '1',
                'config' => '{"api_token":"baru","api_base":"https://example.test/api/v1"}',
            ])
            ->assertRedirect('/admin/sumber');

        $fresh = $source->fresh();
        $this->assertSame('Digisensi Baru', $fresh->name);
        $this->assertSame('baru', $fresh->config['api_token']);
        $this->assertTrue($fresh->is_active);
    }

    public function test_source_update_rejects_invalid_json(): void
    {
        $user = User::factory()->create();
        $source = Source::create([
            'code' => 'moodle',
            'name' => 'Moodle',
            'type' => 'lms',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from("/admin/sumber/{$source->id}/ubah")
            ->put("/admin/sumber/{$source->id}", [
                'code' => 'moodle',
                'name' => 'Moodle',
                'type' => 'lms',
                'base_url' => '',
                'config' => '{bukan json}',
            ])
            ->assertRedirect("/admin/sumber/{$source->id}/ubah")
            ->assertSessionHasErrors('config');

        $this->assertSame('Moodle', $source->fresh()->name);
    }

    public function test_admin_can_manage_tuition_fees_and_payments(): void
    {
        $user = User::factory()->create();
        $class = SchoolClass::create(['name' => 'X-1', 'level' => 'X', 'is_active' => true]);
        $student = Student::create([
            'nisn' => '0012345678',
            'full_name' => 'Budi Santoso',
            'class_id' => $class->id,
            'status' => 'active',
        ]);
        $accountId = $this->createPortalAccount($student);

        $this->actingAs($user)->get('/admin/pembayaran/master')->assertOk()->assertSee('Master Tagihan');

        $this->actingAs($user)->post('/admin/pembayaran/master', [
            'tahun_ajaran' => '2026/2027',
            'nama_tagihan' => 'Tagihan Juli 2026',
            'nominal' => 250000,
            'status' => 'Y',
        ])->assertRedirect();

        $tf = TuitionFee::first();
        $this->assertNotNull($tf);

        $this->actingAs($user)->get('/admin/pembayaran')->assertOk()->assertSee('Tagihan Juli 2026');

        $this->actingAs($user)->post('/admin/pembayaran', [
            'master_spp_id' => $tf->master_spp_id,
            'user_id' => $student->id,
            'kelas' => 'X-1',
            'bulan' => 7,
            'nominal' => 250000,
            'tanggal' => '2026-07-10',
            'status' => 'Lunas',
        ])->assertRedirect();

        $this->assertDatabaseHas('payments', ['user_id' => $accountId, 'nominal' => 250000]);

        // Daftar dan pencarian menampilkan pemilik akun, bukan siswa lain yang students.id-nya sama.
        Student::forceCreate(['id' => $accountId, 'full_name' => 'Siswa Bernomor Sama']);
        $rows = $this->actingAs($user)->get('/admin/pembayaran?q=Budi')->assertOk()->viewData('payments');
        $this->assertSame(['Budi Santoso'], $rows->map(fn ($row) => $row->student->full_name)->all());
        $this->assertCount(0, $this->get('/admin/pembayaran?q=Bernomor')->viewData('payments'));
    }

    public function test_admin_can_manage_violations(): void
    {
        $user = User::factory()->create();
        $class = SchoolClass::create(['name' => 'X-1', 'level' => 'X', 'is_active' => true]);
        $student = Student::create([
            'nisn' => '0012345678',
            'full_name' => 'Budi Santoso',
            'class_id' => $class->id,
            'status' => 'active',
        ]);
        $accountId = $this->createPortalAccount($student);

        $this->actingAs($user)->get('/admin/pelanggaran/master')->assertOk()->assertSee('Master Jenis Pelanggaran');

        $this->actingAs($user)->post('/admin/pelanggaran/master', [
            'violation_types' => 'Terlambat Hadir',
            'bobot' => 10,
        ])->assertRedirect();

        $vt = ViolationType::first();
        $this->assertNotNull($vt);

        $this->actingAs($user)->get('/admin/pelanggaran')->assertOk()->assertSee('Terlambat Hadir');

        $this->actingAs($user)->post('/admin/pelanggaran', [
            'user_id' => $student->id,
            'bentuk_pelanggaran_id' => $vt->bentuk_pelanggaran_id,
            'tanggal' => '2026-07-10',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_violations', ['user_id' => $accountId, 'bobot' => 10]);

        // Daftar dan pencarian menampilkan pemilik akun, bukan siswa lain yang students.id-nya sama.
        Student::forceCreate(['id' => $accountId, 'full_name' => 'Siswa Bernomor Sama']);
        $rows = $this->actingAs($user)->get('/admin/pelanggaran?q=Budi')->assertOk()->viewData('violations');
        $this->assertSame(['Budi Santoso'], $rows->map(fn ($row) => $row->student->full_name)->all());
        $this->assertCount(0, $this->get('/admin/pelanggaran?q=Bernomor')->viewData('violations'));
    }

    public function test_admin_can_manage_permissions(): void
    {
        $user = User::factory()->create();
        $student = Student::create([
            'nisn' => '0012345678',
            'full_name' => 'Budi Santoso',
            'status' => 'active',
        ]);

        $accountId = $this->createPortalAccount($student);

        $this->actingAs($user)->get('/admin/izin/siswa')->assertOk()->assertSee('Manajemen Izin & Sakit Siswa');

        $this->actingAs($user)->post('/admin/izin/siswa', [
            'user_id' => $student->id,
            'tanggal' => '2026-07-10',
            'tanggal_selesai' => '2026-07-11',
            'alasan' => 'Sakit',
            'keterangan' => 'Demam',
            'status' => 'Y',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_permissions', ['user_id' => $accountId, 'alasan' => 'Sakit']);
    }

    public function test_admin_tables_show_export_controls(): void
    {
        $user = User::factory()->create();
        $class = SchoolClass::create(['name' => 'X-1', 'level' => 'X', 'is_active' => true]);
        $student = Student::create([
            'nisn' => '0012345678',
            'full_name' => 'Budi Santoso',
            'class_id' => $class->id,
            'status' => 'active',
        ]);
        $subject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);

        $pages = [
            '/admin/siswa' => '/admin/siswa/export',
            '/admin/kelas' => '/admin/kelas/export',
            '/admin/pegawai' => '/admin/pegawai/export',
            '/admin/mapel' => '/admin/mapel/export',
            '/admin/jadwal' => '/admin/jadwal/export',
            '/admin/raport' => '/admin/raport/export',
            '/admin/pembayaran' => '/admin/pembayaran/export',
            '/admin/pembayaran/master' => '/admin/pembayaran/master/export',
            '/admin/pelanggaran' => '/admin/pelanggaran/export',
            '/admin/pelanggaran/master' => '/admin/pelanggaran/master/export',
            '/admin/izin/siswa' => '/admin/izin/siswa/export',
            '/admin/izin/pegawai' => '/admin/izin/pegawai/export',
            '/admin/profil/jam' => '/admin/profil/jam/export',
            '/admin/profil/lokasi' => '/admin/profil/lokasi/export',
            '/admin/profil/libur' => '/admin/profil/libur/export',
            '/admin/profil/tahun-ajaran' => '/admin/profil/tahun-ajaran/export',
            '/admin/sumber' => '/admin/sumber/export',
            '/admin/log-sinkron' => '/admin/log-sinkron/export',
            '/admin/pengguna' => '/admin/pengguna/export',
        ];

        foreach ($pages as $page => $export) {
            $this->actingAs($user)
                ->get($page)
                ->assertOk()
                ->assertSee('Export')
                ->assertSee('export-dropdown', false)
                ->assertSee('format=pdf', false)
                ->assertSee('format=csv', false)
                ->assertSee('format=xlsx', false)
                ->assertSee($export, false);
        }

        $matrixQuery = http_build_query([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
        ]);

        $this->actingAs($user)
            ->get('/admin/raport/per-mapel?'.$matrixQuery)
            ->assertOk()
            ->assertSee('admin/raport/per-mapel/export', false);

        $this->actingAs($user)
            ->get("/admin/raport/siswa/{$student->id}")
            ->assertOk()
            ->assertSee('/admin/raport/siswa/'.$student->id.'/export', false);

        $this->actingAs($user)
            ->get('/admin/raport/'.$student->id)
            ->assertOk()
            ->assertSee('/admin/raport/siswa/'.$student->id.'/export', false);
    }

    public function test_admin_tables_can_be_exported_as_csv_pdf_and_excel(): void
    {
        $user = User::factory()->create();
        $class = SchoolClass::create(['name' => 'X-1', 'level' => 'X', 'is_active' => true]);
        $student = Student::create([
            'nisn' => '0012345678',
            'full_name' => 'Budi Santoso',
            'class_id' => $class->id,
            'status' => 'active',
        ]);
        Student::create([
            'nisn' => '0099999999',
            'full_name' => 'Siti Aminah',
            'class_id' => $class->id,
            'status' => 'active',
        ]);
        $subject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);

        // CSV dengan filter pencarian tetap membawa filter yang aktif.
        $csv = $this->actingAs($user)->get('/admin/siswa/export?format=csv&q=Budi');
        $csv->assertOk();
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        $this->assertStringContainsString('NISN,Nama,Kelas', $content);
        $this->assertStringContainsString('Budi Santoso', $content);
        $this->assertStringNotContainsString('Siti Aminah', $content);

        // PDF valid dengan header dokumen PDF.
        $pdf = $this->actingAs($user)->get('/admin/siswa/export?format=pdf');
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $pdfContent = $pdf->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfContent);
        $this->assertStringContainsString('Data Siswa', $pdfContent);
        $this->assertStringContainsString('Budi Santoso', $pdfContent);

        // Excel (.xlsx) adalah arsip zip yang valid dan bisa dibuka.
        $xlsx = $this->actingAs($user)->get('/admin/siswa/export?format=xlsx');
        $xlsx->assertOk();
        $xlsx->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $file = $xlsx->baseResponse->getFile();
        $this->assertGreaterThan(1000, $file->getSize());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file->getPathname()) === true);
        $this->assertStringContainsString('Budi Santoso', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();

        // Semua endpoint export admin merespons CSV dengan benar.
        $endpoints = [
            '/admin/siswa/export',
            '/admin/kelas/export',
            '/admin/pegawai/export',
            '/admin/mapel/export',
            '/admin/jadwal/export',
            '/admin/raport/export',
            '/admin/raport/per-mapel/export?class_id='.$class->id.'&subject_id='.$subject->id.'&academic_year=2026/2027&semester=Ganjil',
            '/admin/raport/siswa/'.$student->id.'/export',
            '/admin/pembayaran/export',
            '/admin/pembayaran/master/export',
            '/admin/pelanggaran/export',
            '/admin/pelanggaran/master/export',
            '/admin/izin/siswa/export',
            '/admin/izin/pegawai/export',
            '/admin/profil/jam/export',
            '/admin/profil/lokasi/export',
            '/admin/profil/libur/export',
            '/admin/profil/tahun-ajaran/export',
            '/admin/sumber/export',
            '/admin/log-sinkron/export',
            '/admin/pengguna/export',
        ];

        foreach ($endpoints as $endpoint) {
            $url = $endpoint.(str_contains($endpoint, '?') ? '&' : '?').'format=csv';

            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }

    /**
     * Akun portal dengan ID yang sengaja berbeda dari students.id.
     */
    private function createPortalAccount(Student $student): int
    {
        DB::table('user')->insert(['user_id' => 700, 'nisn' => $student->nisn, 'nama_lengkap' => $student->full_name]);

        ExternalMap::create([
            'source_id' => Source::firstOrCreate(['code' => 'digisensi'], ['name' => 'Digisensi', 'type' => 'database'])->id,
            'entity' => 'user',
            'external_id' => '700',
            'local_type' => Student::class,
            'local_id' => $student->id,
        ]);

        return 700;
    }
}
