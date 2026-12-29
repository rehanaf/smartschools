@extends('admin.layout')

@section('title', $title)
@section('subtitle', $subtitle ?? '')

@section('content')
    <section class="card form-card">
        <form method="post" action="{{ $action }}">
            @csrf
            @if (! in_array($method, ['GET', 'POST'], true))
                @method($method)
            @endif

            <div class="form-grid">
                @foreach ($fields as $field)
                    @php
                        $name = $field['name'];
                        $type = $field['type'] ?? 'text';
                        $value = old($name, data_get($model, $name));
                        $wide = in_array($type, ['textarea', 'json'], true);
                        if ($type === 'json' && is_array($value)) {
                            $value = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                        }
                    @endphp

                    <div class="field {{ $wide ? 'full' : '' }}">
                        @if ($type === 'checkbox')
                            <input type="hidden" name="{{ $name }}" value="0">
                            <label class="check">
                                <input type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)>
                                <span>{{ $field['label'] }}</span>
                            </label>
                        @elseif ($type === 'readonly')
                            <label for="{{ $name }}">{{ $field['label'] }}</label>
                            <input id="{{ $name }}" type="text" value="{{ $value }}" disabled>
                        @else
                            <label for="{{ $name }}">
                                {{ $field['label'] }}
                                @if (! empty($field['required']))<span class="req">*</span>@endif
                            </label>

                            @if ($type === 'select')
                                <select id="{{ $name }}" name="{{ $name }}" @required(! empty($field['required']))>
                                    <option value="">— Pilih —</option>
                                    @foreach ($field['options'] ?? [] as $optionValue => $optionLabel)
                                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            @elseif ($type === 'textarea' || $type === 'json')
                                <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 8 }}"
                                          @if ($type === 'json') spellcheck="false" @endif
                                          @required(! empty($field['required']))>{{ $value }}</textarea>
                            @else
                                <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
                                       value="{{ $type === 'password' ? '' : $value }}"
                                       @if (! empty($field['maxlength'])) maxlength="{{ $field['maxlength'] }}" @endif
                                       @if (! empty($field['placeholder'])) placeholder="{{ $field['placeholder'] }}" @endif
                                       @if ($type === 'password') autocomplete="new-password" @endif
                                       @required(! empty($field['required']))>
                            @endif
                        @endif

                        @error($name)
                            <p class="field-error">{{ $message }}</p>
                        @enderror

                        @if (! empty($field['help']))
                            <p class="field-help">{{ $field['help'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="form-actions">
                <button type="submit" class="btn primary">Simpan</button>
                <a class="btn ghost" href="{{ $backUrl }}">Batal</a>

                @if (! empty($deleteUrl))
                    <span class="spacer"></span>
                    <button type="submit" form="delete-form" class="btn danger-ghost"
                            onclick="return confirm('Hapus data ini? Tindakan ini tidak dapat dibatalkan.')">Hapus</button>
                @endif
            </div>
        </form>

        @if (! empty($deleteUrl))
            <form id="delete-form" method="post" action="{{ $deleteUrl }}" class="hidden-form">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </section>
@endsection
