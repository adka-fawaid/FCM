@php $value = data_get($document->data, $field['name']); @endphp
<div class="document-value-block{{ in_array($field['type'], ['table', 'textarea', 'checkboxes']) ? ' document-value-wide' : '' }}">
    <h3>{{ $field['label'] }}</h3>
    @if ($field['type'] === 'table' && is_array($value))
        <div class="cmf-table-scroll"><table class="cmf-dynamic-table"><thead><tr>@foreach ($field['columns'] as $column)<th>{{ $column['label'] }}</th>@endforeach</tr></thead><tbody>
            @foreach ($value as $row)<tr>@foreach ($field['columns'] as $column)<td>{{ is_array($row) ? ($row[$column['name']] ?? '—') : '—' }}</td>@endforeach</tr>@endforeach
        </tbody></table></div>
    @elseif (is_array($value))
        <p>{{ count($value) ? implode(', ', $value) : '—' }}</p>
    @elseif ($value !== null && $value !== '')
        <p>{!! nl2br(e($value)) !!}</p>
    @else
        <p class="document-empty-value">—</p>
    @endif
</div>
