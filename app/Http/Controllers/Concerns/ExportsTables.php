<?php

namespace App\Http\Controllers\Concerns;

use App\Services\ExportService;
use Illuminate\Http\Request;

trait ExportsTables
{
    /**
     * @param  array<int, array<string, mixed>>  $headers
     * @param  iterable<int, mixed>  $rows
     */
    protected function exportTable(
        Request $request,
        string $title,
        array $headers,
        iterable $rows,
        array $meta = [],
        ?string $filename = null
    ): mixed {
        $format = (string) $request->query('format', 'csv');
        $rows = collect($rows)->map(fn ($row) => array_values((array) $row))->all();

        return app(ExportService::class)->download(
            $format,
            $filename ?: $title,
            $headers,
            $rows,
            $title,
            $meta
        );
    }

    protected function exportHeaders(array $columns): array
    {
        return array_map(fn (array $column) => $column['label'], $columns);
    }

    protected function exportRows(array $columns, iterable $rows): array
    {
        $output = [];

        foreach ($rows as $row) {
            $line = [];

            foreach ($columns as $column) {
                if (isset($column['badge'])) {
                    $badge = $column['badge']($row);
                    $line[] = is_array($badge) ? ($badge['label'] ?? '') : (string) $badge;
                } elseif (isset($column['value'])) {
                    $line[] = $column['value']($row);
                } else {
                    $line[] = data_get($row, $column['key']);
                }
            }

            $output[] = $line;
        }

        return $output;
    }
}
