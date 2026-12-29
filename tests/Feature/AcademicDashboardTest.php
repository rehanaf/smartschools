<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DigisensiAcademic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class AcademicDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_academic_dashboard(): void
    {
        $this->get('/admin/akademik')->assertRedirect('/admin/masuk');
    }

    public function test_academic_dashboard_renders_live_statistics(): void
    {
        $user = User::factory()->create();

        $this->mock(DigisensiAcademic::class, function (MockInterface $mock) {
            $mock->shouldReceive('normalizeDate')->andReturn('2026-12-04');
            $mock->shouldReceive('available')->andReturn(true);
            $mock->shouldReceive('summary')->andReturn([
                'date' => '2026-12-04',
                'school_day' => true,
                'students' => 100,
                'present' => 90,
                'late' => 10,
                'absent' => 10,
                'not_out' => 15,
                'first_in' => '06:31:00',
                'last_in' => '07:45:00',
                'by_status' => ['Tepat Waktu' => 80, 'Terlambat' => 10],
            ]);
            $mock->shouldReceive('trend')->andReturn([
                [
                    'date' => '2026-12-04',
                    'label' => '04 Des',
                    'total' => 90,
                    'present' => 90,
                    'late' => 10,
                    'late_pct' => 11,
                    'height' => 100,
                ],
            ]);
            $mock->shouldReceive('classes')->andReturn([
                [
                    'class' => 'X-1',
                    'total' => 30,
                    'present' => 28,
                    'late' => 3,
                    'absent' => 2,
                    'present_pct' => 93,
                    'late_pct' => 10,
                ],
            ]);
            $mock->shouldReceive('watchlist')->andReturn([
                'late' => [['id' => 1, 'name' => 'Budi Santoso', 'class' => 'X-1', 'count' => 3]],
                'absent' => [['id' => 2, 'name' => 'Siti Aminah', 'class' => 'X-2']],
                'since' => '2026-11-04',
                'date' => '2026-12-04',
            ]);
            $mock->shouldReceive('events')->andReturn([
                'izin' => ['Sakit' => 2],
                'izin_total' => 2,
                'violations' => 1,
                'days' => 30,
                'since' => '2026-11-04',
                'date' => '2026-12-04',
            ]);
        });

        $this->actingAs($user)
            ->get('/admin/akademik?tanggal=2026-12-04')
            ->assertOk()
            ->assertSee('Dashboard Akademik')
            ->assertSee('Hari sekolah')
            ->assertSee('100')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertSee('X-1')
            ->assertSee('93%')
            ->assertSee('Sakit');
    }

    public function test_academic_attendance_page_renders_records(): void
    {
        $user = User::factory()->create();

        $this->mock(DigisensiAcademic::class, function (MockInterface $mock) {
            $mock->shouldReceive('normalizeDate')->andReturn('2026-12-04');
            $mock->shouldReceive('available')->andReturn(true);
            $mock->shouldReceive('records')->andReturn([
                [
                    'id' => 1,
                    'user_id' => 1,
                    'date' => '2026-12-04',
                    'name' => 'Budi Santoso',
                    'class' => 'X-1',
                    'nisn' => '12345',
                    'absen_in' => '07:00:00',
                    'absen_out' => '14:00:00',
                    'status_masuk' => 'Tepat Waktu',
                    'status_pulang' => 'Pulang',
                    'kehadiran' => 'Hadir',
                    'keterangan' => '',
                ],
            ]);
        });

        $this->actingAs($user)
            ->get('/admin/akademik/kehadiran?tanggal=2026-12-04')
            ->assertOk()
            ->assertSee('Data Kehadiran Siswa')
            ->assertSee('Budi Santoso')
            ->assertSee('X-1')
            ->assertSee('12345');
    }

    public function test_academic_dashboard_shows_connection_warning(): void
    {
        $user = User::factory()->create();

        $this->mock(DigisensiAcademic::class, function (MockInterface $mock) {
            $mock->shouldReceive('normalizeDate')->andReturn('2026-12-04');
            $mock->shouldReceive('available')->andReturn(false);
        });

        $this->actingAs($user)
            ->get('/admin/akademik')
            ->assertOk()
            ->assertSee('Tidak dapat terhubung ke Digisensi.')
            ->assertDontSee('Tren Kehadiran');
    }

    public function test_academic_dashboard_exports_csv(): void
    {
        $user = User::factory()->create();

        $this->mock(DigisensiAcademic::class, function (MockInterface $mock) {
            $mock->shouldReceive('normalizeDate')->andReturn('2026-12-04');
            $mock->shouldReceive('available')->andReturn(true);
            $mock->shouldReceive('classes')->andReturn([
                [
                    'class' => 'X-1',
                    'total' => 30,
                    'present' => 28,
                    'late' => 3,
                    'absent' => 2,
                    'present_pct' => 93,
                ],
            ]);
            $mock->shouldReceive('records')->andReturn([
                [
                    'name' => 'Budi Santoso',
                    'class' => 'X-1',
                    'nisn' => '12345',
                    'absen_in' => '07:00:00',
                    'absen_out' => '14:00:00',
                    'status_masuk' => 'Tepat Waktu',
                    'keterangan' => '',
                ],
            ]);
        });

        $summary = $this->actingAs($user)
            ->get('/admin/akademik/export?tanggal=2026-12-04&format=csv');
        $summary->assertOk();
        $summary->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('X-1', $summary->streamedContent());

        $attendance = $this->actingAs($user)
            ->get('/admin/akademik/kehadiran/export?tanggal=2026-12-04&format=csv');
        $attendance->assertOk();
        $this->assertStringContainsString('Budi Santoso', $attendance->streamedContent());
    }
}
