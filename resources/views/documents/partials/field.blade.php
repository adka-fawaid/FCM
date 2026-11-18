@php
    $name = $field['name'];
    $value = old('data.' . $name, data_get($documentData, $name, $field['default_rows'] ?? ''));
    $tableRows = is_array($value) ? $value : [[]];
@endphp

@if ($field['type'] === 'table')
    <div class="cmf-field cmf-field-wide cmf-table-field" data-dynamic-table>
        <div class="cmf-field-title"><span>{{ $field['label'] }}</span></div>
        @if (!empty($field['help'])) <p class="cmf-field-help">{{ $field['help'] }}</p> @endif
        <input type="hidden" name="data[{{ $name }}][_empty][__empty]" value="">
        <div class="cmf-table-scroll">
            <table class="cmf-dynamic-table">
                <thead><tr><th class="row-number-heading">#</th>@foreach ($field['columns'] as $column)<th>{{ $column['label'] }}</th>@endforeach<th class="row-action-heading">Aksi</th></tr></thead>
                <tbody data-table-rows>
                    @foreach ($tableRows as $rowIndex => $row)
                        <tr data-table-row>
                            <td class="row-number">{{ $rowIndex + 1 }}</td>
                            @foreach ($field['columns'] as $column)
                                @php $cell = is_array($row) ? ($row[$column['name']] ?? '') : ''; @endphp
                                <td>@include('documents.partials.table-cell', ['column' => $column, 'name' => 'data[' . $name . '][' . $rowIndex . '][' . $column['name'] . ']', 'value' => $cell])</td>
                            @endforeach
                            <td><button class="remove-row-button" type="button" data-remove-row aria-label="Hapus baris">Hapus</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <template data-row-template>
            <tr data-table-row>
                <td class="row-number"></td>
                @foreach ($field['columns'] as $column)
                    <td>@include('documents.partials.table-cell', ['column' => $column, 'name' => 'data[' . $name . '][__INDEX__][' . $column['name'] . ']', 'value' => ''])</td>
                @endforeach
                <td><button class="remove-row-button" type="button" data-remove-row aria-label="Hapus baris">Hapus</button></td>
            </tr>
        </template>
        <button class="add-row-button" type="button" data-add-row>+ Tambah Baris</button>
    </div>
@elseif ($field['type'] === 'checkboxes')
    <fieldset class="cmf-field cmf-field-wide cmf-choice-field">
        <legend>{{ $field['label'] }}</legend>
        @if (!empty($field['help'])) <p class="cmf-field-help">{{ $field['help'] }}</p> @endif
        <div class="choice-grid">
            @foreach ($field['options'] as $option)
                <label class="choice-option"><input type="checkbox" name="data[{{ $name }}][]" value="{{ $option }}" @checked(is_array($value) && in_array($option, $value, true))><span>{{ $option }}</span></label>
            @endforeach
        </div>
    </fieldset>
@elseif ($field['type'] === 'radio')
    <fieldset class="cmf-field cmf-field-wide cmf-choice-field">
        <legend>{{ $field['label'] }}</legend>
        @if (!empty($field['help'])) <p class="cmf-field-help">{{ $field['help'] }}</p> @endif
        <div class="choice-grid">
            @foreach ($field['options'] as $option)
                <label class="choice-option"><input type="radio" name="data[{{ $name }}]" value="{{ $option }}" @checked($value === $option)><span>{{ $option }}</span></label>
            @endforeach
        </div>
    </fieldset>
@else
    <label class="cmf-field{{ $field['type'] === 'textarea' ? ' cmf-field-wide' : '' }}">
        <span>{{ $field['label'] }}</span>
        @if (!empty($field['help'])) <small class="cmf-field-help">{{ $field['help'] }}</small> @endif
        @if ($field['type'] === 'textarea')
            <textarea name="data[{{ $name }}]" rows="4">{{ is_scalar($value) ? $value : '' }}</textarea>
        @elseif ($field['type'] === 'select')
            <select name="data[{{ $name }}]"><option value="">Pilih...</option>@foreach ($field['options'] as $option)<option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>@endforeach</select>
        @else
            <input type="{{ $field['type'] }}" name="data[{{ $name }}]" value="{{ is_scalar($value) ? $value : '' }}" @if (in_array($name, config('cmf.member_fields'), true)) list="anggota-options" @endif @if ($field['type'] === 'number') step="any" @endif>
        @endif
    </label>
@endif
