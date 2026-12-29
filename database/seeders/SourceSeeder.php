<?php

namespace Database\Seeders;

use App\Models\Source;
use Illuminate\Database\Seeder;

class SourceSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            [
                'code' => 'digisensi',
                'name' => 'Digisensi (SIS)',
                'type' => 'sis',
                'base_url' => 'https://digisensi-sman7.semestalink.id',
            ],
            [
                'code' => 'moodle',
                'name' => 'Moodle CBT',
                'type' => 'lms',
                'base_url' => 'http://192.168.30.120',
            ],
            [
                'code' => 'waha',
                'name' => 'WAHA Gateway',
                'type' => 'gateway',
                'base_url' => 'http://192.168.40.5:3000',
            ],
        ];

        foreach ($sources as $source) {
            Source::updateOrCreate(
                ['code' => $source['code']],
                $source + ['is_active' => true],
            );
        }
    }
}
