@extends('admin.layout')

@section('title', $title)
@section('subtitle', $subtitle ?? '')

@section('content')
    <section class="card">
        <div class="card-head toolbar-head">
            <form method="get" action="{{ url()->current() }}" class="toolbar">
                @if (! empty($searchPlaceholder))
                    <input type="search" name="q" value="{{ $search }}" placeholder="{{ $searchPlaceholder }}" aria-label="Cari">
                @endif

                @foreach ($filters as $filter)
                    <select name="{{ $filter['name'] }}" aria-label="{{ $filter['label'] }}">
                        <option value="">{{ $filter['label'] }}</option>
                        @foreach ($filter['options'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) $filter['selected'] === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @endforeach

                @if (! empty($searchPlaceholder) || ! empty($filters))
                    <button type="submit" class="btn">Terapkan</button>
                    @if ($search !== '' || collect($filters)->contains(fn ($f) => $f['selected'] !== ''))
                        <a class="btn ghost" href="{{ url()->current() }}">Reset</a>
                    @endif
                @endif

                @if (! empty($sort))
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="dir" value="{{ $dir }}">
                @endif
            </form>

            <div class="toolbar">
                @include('admin.partials.export')
                @if (! empty($extraActions))
                    {!! $extraActions !!}
                @endif
                @if (! empty($createUrl))
                    <a class="btn primary" href="{{ $createUrl }}">+ Tambah</a>
                @endif
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th class="{{ $column['class'] ?? '' }}">{{ $column['label'] }}</th>
                        @endforeach
                        @if (! empty($editUrl))
                            <th class="actions-col">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($columns as $column)
                                <td class="{{ $column['class'] ?? '' }}">
                                    @if (isset($column['badge']))
                                        @php($badge = $column['badge']($row))
                                        <span class="badge {{ $badge['tone'] ?? 'gray' }}">{{ $badge['label'] }}</span>
                                    @elseif (isset($column['value']))
                                        {{ $column['value']($row) }}
                                    @else
                                        {{ data_get($row, $column['key']) }}
                                    @endif
                                </td>
                            @endforeach
                            @if (! empty($editUrl))
                                <td class="actions-col">
                                    <a class="link" href="{{ $editUrl($row) }}">Ubah</a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="{{ count($columns) + (! empty($editUrl) ? 1 : 0) }}">
                                Tidak ada data yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $rows->links('admin.partials.pagination') }}
    </section>
@endsection
