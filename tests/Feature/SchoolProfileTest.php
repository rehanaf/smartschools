<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Holiday;
use App\Models\SchoolHour;
use App\Models\SchoolLocation;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_pages_require_login(): void
    {
        $this->get('/admin/profil')->assertRedirect('/admin/masuk');
        $this->get('/admin/profil/jam')->assertRedirect('/admin/masuk');
        $this->get('/admin/profil/lokasi')->assertRedirect('/admin/masuk');
        $this->get('/admin/profil/libur')->assertRedirect('/admin/masuk');
        $this->get('/admin/profil/tahun-ajaran')->assertRedirect('/admin/masuk');
    }

    public function test_profile_can_be_viewed_and_updated(): void
    {
        $user = User::factory()->create();
        $profile = SchoolProfile::current();
        $profile->update([
            'name' => 'SMAN 7 Cirebon',
            'npsn' => '20222149',
            'headmaster_name' => 'Kepala Sekolah Contoh, S.Pd',
        ]);

        $this->actingAs($user)
            ->get('/admin/profil')
            ->assertOk()
            ->assertSee('SMAN 7 Cirebon')
            ->assertSee('20222149')
            ->assertSee('Profil Sekolah')
            ->assertDontSee('Impor dari Digisensi');

        $this->actingAs($user)
            ->put('/admin/profil', [
                'name' => 'SMAN 7 Cirebon Baru',
                'npsn' => '20222149',
                'email' => 'sekolah@example.test',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect('/admin/profil');

        $this->assertSame('SMAN 7 Cirebon Baru', $profile->fresh()->name);
        $this->assertSame('sekolah@example.test', $profile->fresh()->email);
    }

    public function test_school_hours_can_be_created_updated_and_deleted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/admin/profil/jam', [
            'day' => 'Senin',
            'type' => 'siswa',
            'check_in' => '06:30',
            'late_after' => '06:30',
            'check_out' => '15:00',
            'is_active' => '1',
        ])->assertRedirect();

        $hour = SchoolHour::where('day', 'Senin')->where('type', 'siswa')->firstOrFail();
        $this->assertTrue($hour->is_active);

        $this->actingAs($user)
            ->get('/admin/profil/jam')
            ->assertOk()
            ->assertSee('Jam Sekolah')
            ->assertSee('Senin')
            ->assertSee('Siswa');

        $this->actingAs($user)->put('/admin/profil/jam', [
            'hours' => [
                [
                    'id' => $hour->id,
                    'check_in' => '07:00',
                    'late_after' => '07:15',
                    'check_out' => '14:00',
                    'is_active' => '1',
                ],
            ],
        ])->assertRedirect();

        $hour->refresh();
        $this->assertSame('07:00', substr((string) $hour->check_in, 0, 5));
        $this->assertSame('07:15', substr((string) $hour->late_after, 0, 5));
        $this->assertSame('14:00', substr((string) $hour->check_out, 0, 5));

        $this->actingAs($user)
            ->delete("/admin/profil/jam/{$hour->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('school_hours', ['id' => $hour->id]);
    }

    public function test_school_locations_crud(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/profil/lokasi')
            ->assertOk()
            ->assertSee('Lokasi Absensi');

        $this->actingAs($user)->post('/admin/profil/lokasi', [
            'name' => 'Gerbang Utama',
            'address' => 'Jl. Perjuangan',
            'latitude' => '-6.736441',
            'longitude' => '108.535901',
            'radius' => '75',
            'is_active' => '1',
        ])->assertRedirect('/admin/profil/lokasi');

        $location = SchoolLocation::where('name', 'Gerbang Utama')->firstOrFail();
        $this->assertTrue($location->is_active);

        $this->actingAs($user)
            ->get("/admin/profil/lokasi/{$location->id}/ubah")
            ->assertOk()
            ->assertSee('Gerbang Utama');

        $this->actingAs($user)->put("/admin/profil/lokasi/{$location->id}", [
            'name' => 'Gerbang Belakang',
            'address' => 'Jl. Perjuangan',
            'latitude' => '-6.736441',
            'longitude' => '108.535901',
            'radius' => '120',
            'is_active' => '0',
        ])->assertRedirect('/admin/profil/lokasi');

        $location->refresh();
        $this->assertSame('Gerbang Belakang', $location->name);
        $this->assertSame(120, $location->radius);
        $this->assertFalse($location->is_active);

        $this->actingAs($user)
            ->delete("/admin/profil/lokasi/{$location->id}")
            ->assertRedirect('/admin/profil/lokasi');

        $this->assertDatabaseMissing('school_locations', ['id' => $location->id]);
    }

    public function test_holidays_can_be_added_and_removed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/admin/profil/libur', [
            'date' => '2026-12-25',
            'name' => 'Hari Raya Natal',
            'is_national' => '1',
        ])->assertRedirect();

        $holiday = Holiday::whereDate('date', '2026-12-25')->firstOrFail();
        $this->assertTrue($holiday->is_national);

        $this->actingAs($user)
            ->get('/admin/profil/libur')
            ->assertOk()
            ->assertSee('Hari Raya Natal')
            ->assertSee('Nasional');

        $this->actingAs($user)
            ->delete("/admin/profil/libur/{$holiday->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);
    }

    public function test_academic_years_can_be_created_activated_and_removed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/admin/profil/tahun-ajaran', [
            'name' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
        ])->assertRedirect();

        $first = AcademicYear::where('name', '2026/2027')->where('semester', 'Ganjil')->firstOrFail();
        $this->assertTrue($first->is_active);

        $this->actingAs($user)->post('/admin/profil/tahun-ajaran', [
            'name' => '2026/2027',
            'semester' => 'Genap',
            'start_date' => '2027-01-01',
            'end_date' => '2027-06-30',
        ])->assertRedirect();

        $second = AcademicYear::where('name', '2026/2027')->where('semester', 'Genap')->firstOrFail();
        $this->assertFalse($second->is_active);

        $this->actingAs($user)
            ->get('/admin/profil/tahun-ajaran')
            ->assertOk()
            ->assertSee('2026/2027')
            ->assertSee('Ganjil')
            ->assertSee('Genap');

        $this->actingAs($user)
            ->post("/admin/profil/tahun-ajaran/{$second->id}/aktifkan")
            ->assertRedirect();

        $this->assertTrue($second->fresh()->is_active);
        $this->assertFalse($first->fresh()->is_active);

        $this->actingAs($user)
            ->delete("/admin/profil/tahun-ajaran/{$first->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('academic_years', ['id' => $first->id]);
    }
}
