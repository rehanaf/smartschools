<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TeachingAndReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_subjects_can_be_managed_and_imported(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/mapel')
            ->assertOk()
            ->assertSee('Mata Pelajaran')
            ->assertDontSee('Impor dari Digisensi');

        $this->actingAs($user)->post('/admin/mapel', [
            'code' => 'MTK',
            'name' => 'Matematika',
        ])->assertRedirect('/admin/mapel');

        $subject = Subject::where('name', 'Matematika')->firstOrFail();

        $this->actingAs($user)->put("/admin/mapel/{$subject->id}", [
            'code' => 'MTK',
            'name' => 'Matematika Lanjut',
        ])->assertRedirect('/admin/mapel');

        $this->assertSame('Matematika Lanjut', $subject->fresh()->name);

        $this->actingAs($user)
            ->delete("/admin/mapel/{$subject->id}")
            ->assertRedirect('/admin/mapel');

        $this->assertDatabaseMissing('subjects', ['id' => $subject->id]);
    }

    public function test_teaching_schedule_detects_conflicts(): void
    {
        $user = User::factory()->create();
        $class = SchoolClass::create(['name' => 'X-1', 'level' => 'X', 'is_active' => true]);
        $subject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
        $teacher = Employee::create(['nip' => '1985', 'nama_lengkap' => 'Nama Guru, S.Pd.']);

        $this->actingAs($user)
            ->get('/admin/jadwal')
            ->assertOk()
            ->assertSee('Jadwal Mengajar');

        $this->actingAs($user)->post('/admin/jadwal', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'employee_id' => $teacher->pegawai_id,
            'day' => 'Senin',
            'start_time' => '07:00',
            'end_time' => '08:00',
            'room' => 'R-1',
            'is_active' => '1',
        ])->assertRedirect('/admin/jadwal');

        $schedule = TeachingSchedule::firstOrFail();

        $this->actingAs($user)
            ->from('/admin/jadwal/baru')
            ->post('/admin/jadwal', [
                'class_id' => $class->id,
                'subject_id' => $subject->id,
                'employee_id' => $teacher->pegawai_id,
                'day' => 'Senin',
                'start_time' => '07:30',
                'end_time' => '08:30',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/jadwal/baru')
            ->assertSessionHasErrors('start_time');

        $this->actingAs($user)
            ->get("/admin/jadwal?class_id={$class->id}")
            ->assertOk()
            ->assertSee('X-1')
            ->assertSee('Matematika')
            ->assertSee('Nama Guru, S.Pd.')
            ->assertSee('07:00');

        $this->actingAs($user)->put("/admin/jadwal/{$schedule->id}", [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'employee_id' => $teacher->pegawai_id,
            'day' => 'Selasa',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'room' => 'R-2',
            'is_active' => '1',
        ])->assertRedirect("/admin/jadwal?class_id={$class->id}");

        $this->assertSame('Selasa', $schedule->fresh()->day);

        $this->actingAs($user)
            ->delete("/admin/jadwal/{$schedule->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('teaching_schedules', ['id' => $schedule->id]);
    }

    public function test_deleted_employee_is_cleared_from_schedule_and_class(): void
    {
        $teacher = Employee::create(['nip' => '1985', 'nama_lengkap' => 'Nama Guru, S.Pd.']);
        $class = SchoolClass::create(['name' => 'X-1', 'is_active' => true, 'homeroom_employee_id' => $teacher->pegawai_id]);
        $schedule = TeachingSchedule::create(['class_id' => $class->id, 'employee_id' => $teacher->pegawai_id, 'day' => 'Senin', 'start_time' => '07:00']);

        $this->actingAs(User::factory()->create())->delete("/admin/pegawai/{$teacher->pegawai_id}");

        $this->assertModelMissing($teacher);
        $this->assertNull($class->fresh()->homeroom_employee_id);
        $this->assertNull($schedule->fresh()->employee_id);
    }

    public function test_report_card_scores_can_be_saved_and_printed(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
        $class = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'X-1',
            'level' => 'X',
            'is_active' => true,
        ]);
        $student = Student::create([
            'nisn' => null,
            'full_name' => 'Budi Santoso',
            'class_id' => $class->id,
            'status' => 'active',
        ]);
        $subject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);

        Grade::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'type' => 'tugas',
            'score' => 80,
            'max_score' => 100,
            'grade_letter' => 'B',
        ]);

        $this->actingAs($user)
            ->get('/admin/raport')
            ->assertOk()
            ->assertSee('Budi Santoso');

        $this->actingAs($user)
            ->get("/admin/raport/per-mapel?class_id={$class->id}&subject_id={$subject->id}&academic_year=2026%2F2027&semester=Ganjil")
            ->assertOk()
            ->assertSee('Input Nilai per Mapel')
            ->assertSee('Budi Santoso')
            ->assertSee('Matematika')
            ->assertSee('Tugas');

        $this->actingAs($user)->post('/admin/raport/per-mapel', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'scores' => [
                [
                    'student_id' => $student->id,
                    'tugas' => 80,
                    'uts' => 90,
                    'uas' => 100,
                ],
            ],
        ])->assertRedirect();

        $this->assertSame(3, Grade::where('student_id', $student->id)->count());
        $this->assertDatabaseHas('grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'type' => 'uas',
            'score' => 100,
        ]);

        $this->actingAs($user)
            ->get("/admin/raport/{$student->id}?academic_year=2026%2F2027&semester=Ganjil")
            ->assertOk()
            ->assertSee('Laporan Hasil Belajar')
            ->assertSee('Budi Santoso')
            ->assertSee('90')
            ->assertSee('A');
    }

    public function test_grade_template_can_be_downloaded_and_imported(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
        $class = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'X-1',
            'level' => 'X',
            'is_active' => true,
        ]);
        $student = Student::create([
            'nisn' => '12345678',
            'full_name' => 'Siti Aminah',
            'class_id' => $class->id,
            'status' => 'active',
        ]);
        $subject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);

        $query = http_build_query([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
        ]);

        $response = $this->actingAs($user)->get('/admin/raport/per-mapel/template?'.$query);
        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Siti Aminah', $response->streamedContent());

        $csv = "NISN,Nama Siswa,Tugas,UTS,UAS\n12345678,Siti Aminah,80,90,100\n";
        $file = UploadedFile::fake()->createWithContent('nilai.csv', $csv);

        $this->actingAs($user)->post('/admin/raport/per-mapel/import', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'file' => $file,
        ])->assertRedirect();

        $this->assertSame(3, Grade::where('student_id', $student->id)->count());
        $this->assertDatabaseHas('grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'type' => 'tugas',
            'score' => 80,
        ]);
    }

    public function test_student_grades_can_be_managed_individually(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);
        $class = SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'X-1',
            'level' => 'X',
            'is_active' => true,
        ]);
        $student = Student::create([
            'nisn' => '12345678',
            'full_name' => 'Siti Aminah',
            'class_id' => $class->id,
            'status' => 'active',
        ]);
        $subject = Subject::create(['code' => 'BI', 'name' => 'Bahasa Indonesia']);

        $this->actingAs($user)
            ->get('/admin/raport')
            ->assertOk()
            ->assertSee('Siti Aminah');

        $this->actingAs($user)
            ->get("/admin/raport/siswa/{$student->id}")
            ->assertOk()
            ->assertSee('Edit Nilai Siswa')
            ->assertSee('Bahasa Indonesia');

        $this->actingAs($user)->put("/admin/raport/siswa/{$student->id}", [
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'scores' => [
                [
                    'subject_id' => $subject->id,
                    'tugas' => 85,
                    'uts' => 88,
                    'uas' => 92,
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('grades', [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'type' => 'uas',
            'score' => 92,
        ]);
    }
}
