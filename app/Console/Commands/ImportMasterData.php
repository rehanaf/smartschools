<?php

namespace App\Console\Commands;

use App\Services\DigisensiMasterImporter;
use Illuminate\Console\Command;

class ImportMasterData extends Command
{
    protected $signature = 'school:import-master {--schedules : Impor juga draft jadwal mengajar}';

    protected $description = 'Impor mata pelajaran (dan opsional draft jadwal) dari Digisensi.';

    public function handle(DigisensiMasterImporter $importer): int
    {
        try {
            $subjects = $importer->subjects();
            $this->info($subjects['subjects'].' mata pelajaran diimpor.');

            if ($this->option('schedules')) {
                $schedules = $importer->schedules();
                $this->info(sprintf(
                    'Jadwal draft diimpor: %d, dilewati: %d.',
                    $schedules['schedules'],
                    $schedules['skipped']
                ));
            }
        } catch (\Throwable $e) {
            $this->error('Impor gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
