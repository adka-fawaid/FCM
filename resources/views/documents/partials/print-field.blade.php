@php
    $fieldValue = data_get($printDocument->data, $field['name']);
    $fieldType = $field['type'];
    $selectedValues = in_array($fieldType, ['radio', 'checkboxes'], true)
        ? (is_array($fieldValue) ? array_map('strval', $fieldValue) : [(string) $fieldValue])
        : [];
    if ($fieldType === 'radio') $selectedValues = array_slice($selectedValues, 0, 1);
    $displayValue = is_scalar($fieldValue) ? (string) $fieldValue : '';
    if ($fieldType === 'date' && $displayValue !== '') {
        try { $displayValue = \Carbon\Carbon::parse($displayValue)->format('d/m/Y'); } catch (\Throwable $exception) { /* Keep the stored value. */ }
    }
    $tableRows = [];
    if ($fieldType === 'table') {
        $tableRows = is_array($fieldValue) ? array_values(array_filter($fieldValue, 'is_array')) : [];
        if (!$tableRows) $tableRows = $field['default_rows'] ?? [];
        if (!$tableRows) $tableRows = [[], [], []];
    }
@endphp

@if (!empty($field['print_heading']))
    <tr class="print-subheading-row"><th colspan="{{ $printColumns }}">{{ $field['print_heading'] }}</th></tr>
@endif

@if ($fieldType === 'textarea')
    <tr class="print-textarea-block"><td colspan="{{ $printColumns }}">
        @if (empty($field['print_hide_label']))<strong class="print-textarea-label">{{ $field['label'] }}</strong>@endif
        @if (!empty($field['help'])) <div class="print-field-help">{{ $field['help'] }}</div> @endif
        <div class="print-value print-value-multiline">{{ $displayValue }}</div>
    </td></tr>
@elseif ($fieldType === 'table')
    <tr class="print-table-block"><td colspan="{{ $printColumns }}">
        <table class="print-nested-table">
            <thead><tr>@foreach ($field['columns'] as $column)<th>{{ $column['label'] }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($tableRows as $row)
                    <tr>
                        @foreach ($field['columns'] as $column)
                            @php $cellValue = is_array($row) ? ($row[$column['name']] ?? '') : ''; @endphp
                            <td>
                                @if (!empty($column['options']) || ($column['type'] ?? '') === 'select')
                                    @foreach (($column['options'] ?? []) as $option)
                                        <span class="print-option"><span class="print-mark">[<span class="print-mark-space">@if ((string) $cellValue === (string) $option)&#10004;@endif</span>]</span>{{ $option }}</span>
                                    @endforeach
                                @else
                                    {{ is_scalar($cellValue) ? $cellValue : '' }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </td></tr>
@elseif ($fieldType === 'checkboxes')
    <tr class="print-choice-row">
        <th>{{ $field['label'] }}</th>
        <td colspan="{{ $printColumns - 1 }}">
            @if (!empty($field['help'])) <div class="print-field-help">{{ $field['help'] }}</div> @endif
            <div class="print-checkbox-grid">
                @foreach (($field['options'] ?? []) as $option)
                    @php $isSelected = in_array((string) $option, $selectedValues, true); @endphp
                    <span class="print-option">
                        <span class="print-mark">[<span class="print-mark-space">@if ($isSelected)&#10004;@endif</span>]</span>
                        {{ $option }}
                    </span>
                @endforeach
            </div>
        </td>
    </tr>
@elseif ($fieldType === 'radio')
    <tr class="print-choice-row">
        <th>{{ $field['label'] }}</th>
        <td colspan="{{ $printColumns - 1 }}">
            @if (!empty($field['help'])) <div class="print-field-help">{{ $field['help'] }}</div> @endif
            @foreach (($field['options'] ?? []) as $option)
                @php $isSelected = in_array((string) $option, $selectedValues, true); @endphp
                <span class="print-option">
                    @if ($fieldType === 'radio' && ($field['appearance'] ?? null) !== 'square')
                        <span class="print-mark">(<span class="print-mark-space">@if ($isSelected)&#10004;@endif</span>)</span>
                    @else
                        <span class="print-mark">[<span class="print-mark-space">@if ($isSelected)&#10004;@endif</span>]</span>
                    @endif
                    {{ $option }}
                </span>
            @endforeach
        </td>
    </tr>
@else
    <tr class="print-value-row">
        <th>{{ $field['label'] }}</th>
        <td colspan="{{ $printColumns - 1 }}">{{ $displayValue }}</td>
    </tr>
@endif
