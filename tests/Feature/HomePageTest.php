<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_lists_all_apps(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Portal Siswa')
            ->assertSee('Portal Wali Murid')
            ->assertSee('CBT / Ujian Online')
            ->assertSee('Panel Admin')
            ->assertSee('Digisensi')
            ->assertSee('SMAN 7 Cirebon');
    }

    public function test_home_page_links_point_to_the_right_apps(): void
    {
        $response = $this->get('/');

        $response->assertSee('href="/portal/masuk"', false)
            ->assertSee('href="/portal/masuk?role=wali"', false)
            ->assertSee('href="https://cbt-sman7.semestalink.id"', false)
            ->assertSee('href="/admin"', false)
            ->assertSee('digisensi-sman7.semestalink.id', false);
    }

    public function test_home_css_is_served(): void
    {
        $path = public_path('assets/home.css');

        $this->assertFileExists($path);
        $this->assertGreaterThan(1000, filesize($path));
    }
}
