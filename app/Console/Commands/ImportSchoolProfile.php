<?php

namespace App\Console\Commands;

use App\Services\DigisensiProfileImporter;
use Illuminate\Console\Command;

class ImportSchoolProfile extends Command
{
    protected $signature = 'school:import-profile';

    protected $description = 'Impor profil sekolah, jam, lokasi, libur, dan tahun ajaran dari Digisensi (read-only).';

    public function handle(DigisensiProfileImporter $importer): int
    {
        try {
            $result = $importer->import();
        } catch (\Throwable $e) {
            $this->error('Impor gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Profil sekolah diimpor — %d jam, %d lokasi, %d libur, %d tahun ajaran.',
            $result['hours'],
            $result['locations'],
            $result['holidays'],
            $result['years']
        ));

        return self::SUCCESS;
    }
}
