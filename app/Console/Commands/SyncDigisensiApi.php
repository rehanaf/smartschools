<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\ExternalMap;
use App\Models\SchoolClass;
use App\Models\Source;
use App\Models\Student;
use App\Models\SyncRun;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncDigisensiApi extends Command
{
    protected $signature = 'sync:digisensi-api {--entity=* : classes|employees|students|guardians (default all)}';
    protected $description = 'Sync master data from Digisensi REST API (read-only) into the hub';

    public function handle(): int
    {
        $source = Source::where('code', 'digisensi')->first();
        if (! $source) {
            $this->error('Source "digisensi" not found. Run db:seed first.');
            return self::FAILURE;
        }

        $base = rtrim((string) ($source->config['api_base'] ?? ($source->base_url.'/api/v1')), '/');
        $token = (string) ($source->config['api_token'] ?? '');
        if ($token === '') {
            $this->error('Digisensi API token missing. Set sources.config["api_token"] for source digisensi.');
            return self::FAILURE;
        }

        $entities = $this->option('entity');
        if (empty($entities)) $entities = ['classes', 'employees', 'students', 'guardians'];

        foreach ($entities as $entity) {
            $method = 'sync'.ucfirst($entity);
            if (! method_exists($this, $method)) {
                $this->warn("Unknown entity: {$entity}");
                continue;
            }
            $this->$method($source, $base, $token);
        }

        $source->forceFill(['last_synced_at' => now()])->save();
        $this->info('Digisensi API sync finished.');
        return self::SUCCESS;
    }

    private function getJson(string $base, string $token, string $resource, array $query = []): array
    {
        $res = Http::acceptJson()->timeout(30)->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Api-Key' => $token,
        ])->get($base.'/'.$resource, $query);

        if (! $res->ok()) {
            throw new \RuntimeException("HTTP {$res->status()} for {$resource}: ".substr($res->body(), 0, 200));
        }
        $json = $res->json();
        if (!is_array($json) || !($json['ok'] ?? false)) {
            throw new \RuntimeException('Invalid API response for '.$resource);
        }
        return $json;
    }

    private function startRun(Source $source, string $entity): SyncRun
    {
        return SyncRun::create([
            'source_id' => $source->id,
            'entity' => $entity,
            'driver' => 'api',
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

    private function syncClasses(Source $source, string $base, string $token): void
    {
        $run = $this->startRun($source, 'classes');
        $stats = ['total' => 0, 'created' => 0, 'updated' => 0, 'failed' => 0];
        $json = $this->getJson($base, $token, 'classes');
        $rows = $json['data'] ?? [];
        $stats['total'] = count($rows);
        foreach ($rows as $row) {
            try {
                $name = trim((string) ($row['name'] ?? ''));
                $class = SchoolClass::updateOrCreate(
                    ['name' => $name, 'academic_year_id' => null],
                    ['level' => $this->guessLevel($name), 'code' => 'DGS-K-'.$row['id'], 'is_active' => true]
                );
                $class->wasRecentlyCreated ? $stats['created']++ : $stats['updated']++;
                $this->map($source, 'kelas', (string) $row['id'], SchoolClass::class, $class->id);
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->warn("kelas {$row['id']}: {$e->getMessage()}");
            }
        }
        $this->finishRun($run, $stats);
        $this->info("classes: {$stats['created']} created, {$stats['updated']} updated, {$stats['failed']} failed");
    }

    private function syncEmployees(Source $source, string $base, string $token): void
    {
        $run = $this->startRun($source, 'employees');
        $stats = ['total' => 0, 'created' => 0, 'updated' => 0, 'failed' => 0];
        $page = 1;
        do {
            $json = $this->getJson($base, $token, 'employees', ['page' => $page, 'per_page' => 200]);
            $rows = $json['data'] ?? [];
            $stats['total'] += count($rows);
            foreach ($rows as $row) {
                try {
                    $nip = trim((string) ($row['nip'] ?? '')) ?: null;
                    $existing = null;
                    $map = ExternalMap::where(['source_id' => $source->id, 'entity' => 'pegawai', 'external_id' => (string) $row['id']])->first();
                    if ($map?->local_id) $existing = Employee::find($map->local_id);
                    if (! $existing && $nip) $existing = Employee::where('nip', $nip)->first();
                    $data = [
                        'nip' => $nip,
                        'full_name' => trim((string) ($row['full_name'] ?? '')) ?: 'Pegawai '.$row['id'],
                        'gender' => $this->normalizeGender($row['gender'] ?? null),
                        'email' => trim((string) ($row['email'] ?? '')) ?: null,
                        'phone' => trim((string) ($row['phone'] ?? '')) ?: null,
                        'position' => trim((string) ($row['position'] ?? '')) ?: null,
                        'status' => ($row['active'] ?? 'Y') === 'Y' ? 'active' : 'inactive',
                    ];
                    $employee = $existing ? tap($existing)->update($data) : Employee::create($data);
                    $existing ? $stats['updated']++ : $stats['created']++;
                    $this->map($source, 'pegawai', (string) $row['id'], Employee::class, $employee->id);
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->warn("pegawai {$row['id']}: {$e->getMessage()}");
                }
            }
            $page++;
            $total = (int) (($json['meta']['total'] ?? 0));
        } while (($page - 1) * 200 < $total);

        $this->finishRun($run, $stats);
        $this->info("employees: {$stats['created']} created, {$stats['updated']} updated, {$stats['failed']} failed");
    }

    private function syncStudents(Source $source, string $base, string $token): void
    {
        $run = $this->startRun($source, 'students');
        $stats = ['total' => 0, 'created' => 0, 'updated' => 0, 'failed' => 0];
        $classMap = SchoolClass::query()->whereNull('academic_year_id')->pluck('id', 'name');
        $page = 1;
        do {
            $json = $this->getJson($base, $token, 'students', ['page' => $page, 'per_page' => 200]);
            $rows = $json['data'] ?? [];
            $stats['total'] += count($rows);
            foreach ($rows as $row) {
                try {
                    $nisn = trim((string) ($row['nisn'] ?? '')) ?: null;
                    $existing = null;
                    $map = ExternalMap::where(['source_id' => $source->id, 'entity' => 'user', 'external_id' => (string) $row['id']])->first();
                    if ($map?->local_id) $existing = Student::find($map->local_id);
                    if (! $existing && $nisn) $existing = Student::where('nisn', $nisn)->first();
                    $kelas = trim((string) ($row['class_name'] ?? ''));
                    $classId = $kelas !== '' ? ($classMap[$kelas] ?? null) : null;
                    $data = [
                        'nisn' => $nisn,
                        'nis' => null,
                        'full_name' => trim((string) ($row['full_name'] ?? '')) ?: 'Siswa '.$row['id'],
                        'gender' => $this->normalizeGender($row['gender'] ?? null),
                        'birth_date' => $this->parseDate($row['birth_date'] ?? null),
                        'email' => trim((string) ($row['email'] ?? '')) ?: null,
                        'phone' => trim((string) ($row['phone'] ?? '')) ?: null,
                        'class_id' => $classId,
                        'status' => ($row['active'] ?? 'Y') === 'Y' ? 'active' : 'inactive',
                    ];
                    $student = $existing ? tap($existing)->update($data) : Student::create($data);
                    $existing ? $stats['updated']++ : $stats['created']++;
                    $this->map($source, 'user', (string) $row['id'], Student::class, $student->id);
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->warn("siswa {$row['id']}: {$e->getMessage()}");
                }
            }
            $page++;
            $total = (int) (($json['meta']['total'] ?? 0));
        } while (($page - 1) * 200 < $total);

        $this->finishRun($run, $stats);
        $this->info("students: {$stats['created']} created, {$stats['updated']} updated, {$stats['failed']} failed");
    }

    private function syncGuardians(Source $source, string $base, string $token): void
    {
        // guardians table exists in hub; map by nisn+phone later if needed. For now just validate endpoint reachability by counting.
        $json = $this->getJson($base, $token, 'guardians', ['page' => 1, 'per_page' => 1]);
        $this->info('guardians available in API: '.((int)($json['meta']['total'] ?? 0)));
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
        if (preg_match('/^(XII|XI|X|IX|VIII|VII)\\b/i', $name, $m)) return strtoupper($m[1]);
        return null;
    }
}
