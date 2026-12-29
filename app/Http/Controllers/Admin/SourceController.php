<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsTables;
use App\Http\Controllers\Controller;
use App\Models\Source;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SourceController extends Controller
{
    use ExportsTables;

    public function index()
    {
        $rows = Source::withCount(['externalMaps', 'syncRuns'])->orderBy('name')->get();

        return view('admin.sources.index', compact('rows') + [
            'exportRoute' => 'admin.sources.export',
        ]);
    }

    public function export(Request $request)
    {
        $sources = Source::withCount(['externalMaps', 'syncRuns'])->orderBy('name')->get();

        $rows = $sources->map(fn (Source $source) => [
            $source->name,
            $source->code,
            $source->type,
            $source->base_url ?: '—',
            $source->external_maps_count,
            $source->sync_runs_count,
            $source->last_synced_at?->translatedFormat('d M Y H:i') ?? 'Belum pernah',
            $source->is_active ? 'Aktif' : 'Nonaktif',
        ]);

        return $this->exportTable(
            $request,
            'Sumber Data',
            ['Sumber', 'Kode', 'Tipe', 'Base URL', 'Peta', 'Sync', 'Terakhir Sync', 'Status'],
            $rows,
            [],
            'sumber-data'
        );
    }

    public function edit(Source $source)
    {
        return view('admin.sources.form', compact('source'));
    }

    public function update(Request $request, Source $source)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', 'max:30'],
            'base_url' => ['nullable', 'url:http,https', 'max:255'],
            'config' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $config = null;
        if (trim((string) $request->input('config')) !== '') {
            $config = json_decode((string) $request->input('config'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw ValidationException::withMessages([
                    'config' => 'JSON tidak valid: '.json_last_error_msg(),
                ]);
            }
        }

        $data['config'] = $config;
        $data['is_active'] = $request->boolean('is_active');

        $source->update($data);

        return redirect()->route('admin.sources.index')->with('status', 'Sumber data diperbarui.');
    }
}
