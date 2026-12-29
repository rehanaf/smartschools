<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\SyncRun;
use Illuminate\Http\Request;

class SyncRunController extends Controller
{
    use ExportsTables;

    public function index(Request $request)
    {
        $rows = $this->filteredQuery($request)->latest('id')->paginate(25)->withQueryString();

        return view('admin.sync-runs.index', [
            'rows' => $rows,
            'status' => (string) $request->query('status', ''),
            'entity' => (string) $request->query('entity', ''),
            'driver' => (string) $request->query('driver', ''),
            'entities' => SyncRun::query()->distinct()->orderBy('entity')->pluck('entity')->filter()->all(),
            'exportRoute' => 'admin.sync-runs.export',
        ]);
    }

    public function export(Request $request)
    {
        $runs = $this->filteredQuery($request)->with('source')->latest('id')->get();

        $rows = $runs->map(fn (SyncRun $run) => [
            $run->started_at?->translatedFormat('d M Y H:i:s') ?? '—',
            $run->entity ?: '—',
            $run->driver ?: '—',
            $run->status,
            $run->total ?? 0,
            $run->created_count ?? 0,
            $run->updated_count ?? 0,
            $run->failed_count ?? 0,
            $run->source?->name ?? '—',
        ]);

        return $this->exportTable(
            $request,
            'Log Sinkronisasi',
            ['Mulai', 'Entitas', 'Driver', 'Status', 'Total', 'Baru', 'Ubah', 'Gagal', 'Sumber'],
            $rows,
            [
                $request->filled('status') ? 'Status: '.$request->query('status') : null,
                $request->filled('entity') ? 'Entitas: '.$request->query('entity') : null,
                $request->filled('driver') ? 'Driver: '.$request->query('driver') : null,
            ],
            'log-sinkronisasi'
        );
    }

    private function filteredQuery(Request $request)
    {
        $query = SyncRun::query();

        if (in_array($status = $request->query('status'), ['running', 'success', 'failed'], true)) {
            $query->where('status', $status);
        }

        if ($entity = $request->query('entity')) {
            $query->where('entity', $entity);
        }

        if (in_array($driver = $request->query('driver'), ['api', 'db'], true)) {
            $query->where('driver', $driver);
        }

        return $query;
    }

    public function show(SyncRun $syncRun)
    {
        $syncRun->load('source');

        return view('admin.sync-runs.show', ['run' => $syncRun]);
    }
}
