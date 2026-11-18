@if ($column['type'] === 'textarea')
    <textarea name="{{ $name }}" rows="2" aria-label="{{ $column['label'] }}">{{ $value }}</textarea>
@elseif ($column['type'] === 'select')
    <select name="{{ $name }}" aria-label="{{ $column['label'] }}"><option value="">Pilih...</option>@foreach ($column['options'] as $option)<option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>@endforeach</select>
@else
    <input type="{{ $column['type'] }}" name="{{ $name }}" value="{{ $value }}" aria-label="{{ $column['label'] }}" @if (in_array($column['name'], config('cmf.member_fields'), true)) list="anggota-options" @endif @if ($column['type'] === 'number') step="any" @endif>
@endif
