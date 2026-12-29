@php
    $exportRoute = $exportRoute ?? null;
    $exportParams = $exportParams ?? [];
@endphp
@if (! empty($exportRoute))
    @php
        $exportQuery = array_merge(request()->query(), $exportParams);
        unset($exportQuery['page'], $exportQuery['format']);
        $exportFormats = [
            'pdf' => ['label' => 'PDF', 'desc' => 'Dokumen PDF siap cetak'],
            'csv' => ['label' => 'CSV', 'desc' => 'Data tabel untuk Excel'],
            'xlsx' => ['label' => 'Excel', 'desc' => 'Workbook .xlsx'],
        ];
    @endphp
    <div class="export-group" aria-label="Export data tabel">
        <div class="export-menu" data-export-menu>
            <button type="button" class="btn sm primary export-toggle" data-export-toggle
                    aria-haspopup="true" aria-expanded="false">
                Export <span class="export-caret" aria-hidden="true">▾</span>
            </button>
            <div class="export-dropdown" role="menu">
                @foreach ($exportFormats as $format => $item)
                    <a class="export-option" role="menuitem"
                       href="{{ route($exportRoute, array_merge($exportQuery, ['format' => $format])) }}">
                        <strong>{{ $item['label'] }}</strong>
                        <small>{{ $item['desc'] }}</small>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif
