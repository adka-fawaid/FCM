@php
    $name = $field['name'];
    $value = old('data.' . $name, data_get($documentData, $name, $field['default_rows'] ?? ''));
    $isDocumentReference = in_array($name, ['nomor_rfc', 'nomor_deployment', 'nomor_rollback'], true);
    if ($isDocumentReference) {
        $field['type'] = 'select';
        $field['options'] = $referenceOptions[$name] ?? [];
    }
    if ($field['type'] === 'radio' && is_array($value)) {
        $value = reset($value);
    }
    $tableRows = is_array($value) ? array_values(array_filter($value, 'is_array')) : [[]];
    $selectedMember = $members->first(function ($memberOption) use ($value) { return is_scalar($value) && (string) $value === $memberOption->nama . ' (' . $memberOption->nik . ')'; });
    $memberDisplayValue = $selectedMember ? $selectedMember->nik . ' - ' . $selectedMember->nama : (is_scalar($value) ? $value : '');
@endphp
@if ($field['type'] === 'table')
    <div class="cmf-field cmf-field-wide cmf-table-field" data-dynamic-table data-field-name="{{ $name }}">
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
                            <td><button class="remove-row-button" type="button" data-remove-row aria-label="Hapus baris" title="Hapus baris"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6"/></svg></button></td>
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
                <td><button class="remove-row-button" type="button" data-remove-row aria-label="Hapus baris" title="Hapus baris"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6"/></svg></button></td>
            </tr>
        </template>
        <button class="add-row-button" type="button" data-add-row><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah Baris</button>
    </div>
@elseif ($field['type'] === 'checkboxes')
    <fieldset class="cmf-field cmf-field-wide cmf-choice-field">
        <legend>{{ $field['label'] }}</legend>
        @if (!empty($field['help'])) <p class="cmf-field-help">{{ $field['help'] }}</p> @endif
        <div class="choice-grid">
            @foreach ($field['options'] as $option)
                <label class="choice-option choice-option-square"><input type="checkbox" name="data[{{ $name }}][]" value="{{ $option }}" {{ is_array($value) && in_array((string) $option, array_map('strval', $value), true) ? 'checked' : '' }}><span>{{ $option }}</span></label>
            @endforeach
        </div>
    </fieldset>
@elseif ($field['type'] === 'radio')
    <fieldset class="cmf-field cmf-field-wide cmf-choice-field">
        <legend>{{ $field['label'] }}</legend>
        @if (!empty($field['help'])) <p class="cmf-field-help">{{ $field['help'] }}</p> @endif
        <div class="choice-grid">
            @foreach ($field['options'] as $option)
                <label class="choice-option{{ (($field['appearance'] ?? null) === 'square') ? ' choice-option-square' : '' }}"><input type="radio" name="data[{{ $name }}]" value="{{ $option }}" {{ (string) $value === (string) $option ? 'checked' : '' }}><span>{{ $option }}</span></label>
            @endforeach
        </div>
    </fieldset>
@else
    <label class="cmf-field{{ $field['type'] === 'textarea' ? ' cmf-field-wide' : '' }}">
        <span>{{ $field['label'] }}</span>
        @if ($field['type'] === 'textarea')
            <textarea name="data[{{ $name }}]" rows="4" placeholder="{{ $field['placeholder'] ?? '' }}">{{ is_scalar($value) ? $value : '' }}</textarea>
        @elseif ($field['type'] === 'select')
            <select name="data[{{ $name }}]" @if ($isDocumentReference) data-document-reference="{{ $name }}" @endif @if (in_array($name, ['nomor_deployment', 'nomor_rollback'], true)) data-reference-parent="nomor_rfc" @endif>
                <option value="">{{ $name === 'nomor_rfc' ? 'Pilih CR...' : 'Pilih dokumen...' }}</option>
                @foreach ($field['options'] as $option)
                    @php
                        $optionValue = is_array($option) ? $option['value'] : $option;
                        $optionLabel = is_array($option) ? $option['label'] : $option;
                        $optionParent = is_array($option) ? ($option['parent_cr'] ?? null) : null;
                    @endphp
                    <option value="{{ $optionValue }}" @if ($optionParent) data-parent-cr="{{ $optionParent }}" @endif {{ (string) $value === (string) $optionValue ? 'selected' : '' }}>{{ $optionLabel }}</option>
                @endforeach
            </select>
        @else
            @if (in_array($name, config('cmf.member_fields'), true))
                <div class="member-combobox" data-member-combobox>
                    <input type="text" data-member-search value="{{ $memberDisplayValue }}" placeholder="Pilih anggota atau ketik nama..." autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false">
                    <input type="hidden" name="data[{{ $name }}]" data-member-value value="{{ is_scalar($value) ? $value : '' }}">
                    <div class="member-combobox-options" data-member-options role="listbox" hidden>
                    @foreach ($members as $memberOption)
                        @php $memberValue = $memberOption->nama . ' (' . $memberOption->nik . ')'; @endphp
                        <button type="button" class="member-combobox-option" data-member-option data-value="{{ $memberValue }}" data-label="{{ $memberOption->nik }} - {{ $memberOption->nama }}" role="option">{{ $memberOption->nik }} - {{ $memberOption->nama }}</button>
                    @endforeach
                    </div>
                </div>
            @else
                <input type="{{ $field['type'] }}" name="data[{{ $name }}]" value="{{ is_scalar($value) ? $value : '' }}" @if ($field['type'] === 'number') step="any" @endif>
            @endif
        @endif
    </label>
@endif
