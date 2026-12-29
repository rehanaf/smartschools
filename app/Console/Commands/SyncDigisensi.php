<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\ExternalMap;
use App\Models\SchoolClass;
use App\Models\Source;
use App\Models\Student;
use App\Models\SyncRun;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncDigisensi extends Command
{
    protected $signature = 'sync:digisensi {--entity=* : classes|employees|students (default all)} {--force : Run the deprecated direct-DB sync}';
    protected $description = '(DEPRECATED) Sync master data via direct DB connection. Use sync:digisensi-api instead.';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('sync:digisensi is deprecated. Use sync:digisensi-api as the single sync path (or pass --force for the DB fallback).');

            return self::INVALID;
        }

        $source = Source::where('code', 'digisensi')->first();
        if (! $source) {
            $this->error('Source "digisensi" not found. Run db:seed first.');
            return self::FAILURE;
        }

        $entities = $this->option('entity');
        if (empty($entities)) {
            $entities = ['classes', 'employees', 'students'];
        }

        foreach ($entities as $entity) {
            $method = 'sync'.ucfirst($entity);
            if (! method_exists($this, $method)) {
                $this->warn("Unknown entity: {$entity}");
                continue;
            }
            $this->$method($source);
        }

        $source->forceFill(['last_synced_at' => now()])->save();
        $this->info('Digisensi sync finished.');
        return self::SUCCESS;
    }

    private function startRun(Source $source, string $entity): SyncRun
    {
        return SyncRun::create([
            'source_id' => $source->id,
            'entity' => $entity,
            'driver' => 'db',
            'status' => 'running',
            'started_at' => now(),
        ]);
    }

    private function finishRun(SyncRun $run, array $stats, ?string $message = null): void
    {
        $run->update([
            'status' => ($stats['failed'] ?? 0) > 0 ? 'partial' : 'success',
            'finished_at' => now(),
            'total' => $stats['total'] ?? 0,
            'created_count' => $stats['created'] ?? 0,
            'updated_count' => $stats['updated'] ?? 0,
            'failed_count' => $stats['failed'] ?? 0,
            'message' => $message,
        ]);
    }

    private function map(Source $source, string $entity, string $externalId, string $localType, int $localId): void
    {
        ExternalMap::updateOrCreate(
            ['source_id' => $source->id, 'entity' => $entity, 'external_id' => $externalId],
            ['local_type' => $localType, 'local_id' => $localId, 'synced_at' => now()]
        );
    }

    private function syncClasses(Source $source): void
    {
        $run = $this->startRun($source, 'classes');
        $stats = ['total' => 0, 'created' => 0, 'updated' => 0, 'failed' => 0];
        $rows = DB::connection('digisensi')->table('kelas')->select('kelas_id', 'nama_kelas', 'parent_id')->get();
        $stats['total'] = $rows->count();

        foreach ($rows as $row) {
            try {
                $name = trim((string) $row->nama_kelas);
                $class = SchoolClass::updateOrCreate(
                    ['name' => $name, 'academic_year_id' => null],
                    [
                        'level' => $this->guessLevel($name),
                        'code' => 'DGS-K-'.$row->kelas_id,
                        'is_active' => true,
                    ]
                );
                $class->wasRecentlyCreated ? $stats['created']++ : $stats['updated']++;
                $this->map($source, 'kelas', (string) $row->kelas_id, SchoolClass::class, $class->id);
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->warn("kelas {$row->kelas_id}: {$e->getMessage()}");
            }
        }
        $this->finishRun($run, $stats);
        $this->info("classes: {$stats['created']} created, {$stats['updated']} updated, {$stats['failed']} failed");
    }

    private function syncEmployees(Source $source): void
    {
        $run = $this->startRun($source, 'employees');
        $stats = ['total' => 0, 'created' => 0, 'updated' => 0, 'failed' => 0];
        $rows = DB::connection('digisensi')->table('pegawai')
            ->select('pegawai_id', 'nip', 'nama_lengkap', 'jenis_kelamin', 'email', 'telp', 'jabatan', 'active')
            ->get();
        $stats['total'] = $rows->count();

        foreach ($rows as $row) {
            try {
                $nip = trim((string) ($row->nip ?? '')) ?: null;
                $email = trim((string) ($row->email ?? '')) ?: null;
                $existing = null;
                $map = ExternalMap::where(['source_id' => $source->id, 'entity' => 'pegawai', 'external_id' => (string) $row->pegawai_id])->first();
                if ($map?->local_id) $existing = Employee::find($map->local_id);
                if (! $existing && $nip) $existing = Employee::where('nip', $nip)->first();

                $data = [
                    'nip' => $nip,
                    'full_name' => trim((string) $row->nama_lengkap) ?: 'Pegawai '.$row->pegawai_id,
                    'gender' => $this->normalizeGender($row->jenis_kelamin ?? null),
                    'email' => $email,
                    'phone' => trim((string) ($row->telp ?? '')) ?: null,
                    'position' => trim((string) ($row->jabatan ?? '')) ?: null,
                    'status' => ($row->active ?? 'Y') === 'Y' ? 'active' : 'inactive',
                ];

                $employee = $existing ? tap($existing)->update($data) : Employee::create($data);
                $existing ? $stats['updated']++ : $stats['created']++;
                $this->map($source, 'pegawai', (string) $row->pegawai_id, Employee::class, $employee->id);
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->warn("pegawai {$row->pegawai_id}: {$e->getMessage()}");
            }
        }
        $this->finishRun($run, $stats);
        $this->info("employees: {$stats['created']} created, {$stats['updated']} updated, {$stats['failed']} failed");
    }

    private function syncStudents(Source $source): void
    {
        $run = $this->startRun($source, 'students');
        $stats = ['total' => 0, 'created' => 0, 'updated' => 0, 'failed' => 0];
        $classMap = SchoolClass::query()->whereNull('academic_year_id')->pluck('id', 'name');

        DB::connection('digisensi')->table('user')
            ->select('user_id', 'nisn', 'nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'email', 'telp', 'kelas', 'active', 'status')
            ->orderBy('user_id')
            ->chunkById(500, function ($rows) use ($source, $classMap, &$stats) {
                $stats['total'] += $rows->count();
                foreach ($rows as $row) {
                    try {
                        $nisn = trim((string) ($row->nisn ?? '')) ?: null;
                        $email = trim((string) ($row->email ?? '')) ?: null;
                        $existing = null;
                        $map = ExternalMap::where(['source_id' => $source->id, 'entity' => 'user', 'external_id' => (string) $row->user_id])->first();
                        if ($map?->local_id) $existing = Student::find($map->local_id);
                        if (! $existing && $nisn) $existing = Student::where('nisn', $nisn)->first();

                        $kelas = trim((string) ($row->kelas ?? ''));
                        $classId = $kelas !== '' ? ($classMap[$kelas] ?? null) : null;

                        $data = [
                            'nisn' => $nisn,
                            'nis' => null,
                            'full_name' => trim((string) $row->nama_lengkap) ?: 'Siswa '.$row->user_id,
                            'gender' => $this->normalizeGender($row->jenis_kelamin ?? null),
                            'birth_date' => $this->parseDate($row->tanggal_lahir ?? null),
                            'email' => $email,
                            'phone' => trim((string) ($row->telp ?? '')) ?: null,
                            'class_id' => $classId,
                            'status' => ($row->active ?? 'Y') === 'Y' ? 'active' : 'inactive',
                        ];

                        $student = $existing ? tap($existing)->update($data) : Student::create($data);
                        $existing ? $stats['updated']++ : $stats['created']++;
                        $this->map($source, 'user', (string) $row->user_id, Student::class, $student->id);
                    } catch (\Throwable $e) {
                        $stats['failed']++;
                        $this->warn("siswa {$row->user_id}: {$e->getMessage()}");
                    }
                }
            }, 'user_id');

        $this->finishRun($run, $stats);
        $this->info("students: {$stats['created']} created, {$stats['updated']} updated, {$stats['failed']} failed");
    }

    private function normalizeGender(?string $value): ?string
    {
        $v = strtoupper(trim((string) $value));
        return match ($v) {
            'L', 'LAKI-LAKI', 'LAKI LAKI', 'M', 'MALE' => 'L',
            'P', 'PEREMPUAN', 'F', 'FEMALE' => 'P',
            default => null,
        };
    }

    private function parseDate(?string $value): ?string
    {
        $v = trim((string) $value);
        if ($v === '' || $v === '0000-00-00') return null;
        try {
            return \Illuminate\Support\Carbon::parse($v)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function guessLevel(string $name): ?string
    {
        if (preg_match('/^(XII|XI|X|IX|VIII|VII)\b/i', $name, $m)) return strtoupper($m[1]);
        return null;
    }
}
