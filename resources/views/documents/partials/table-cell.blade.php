@if ($column['type'] === 'textarea')
    <textarea name="{{ $name }}" rows="2" aria-label="{{ $column['label'] }}">{{ $value }}</textarea>
@elseif ($column['type'] === 'select')
    <div class="cmf-table-choice" role="radiogroup" aria-label="{{ $column['label'] }}">
        @foreach ($column['options'] as $option)
            <label><input type="radio" name="{{ $name }}" value="{{ $option }}" {{ (string) $value === (string) $option ? 'checked' : '' }}><span>{{ $option }}</span></label>
        @endforeach
    </div>
@elseif (in_array($column['name'], config('cmf.member_fields'), true))
    @php
        $selectedMember = $members->first(function ($memberOption) use ($value) { return (string) $value === $memberOption->nama . ' (' . $memberOption->nik . ')'; });
        $memberDisplayValue = $selectedMember ? $selectedMember->nik . ' - ' . $selectedMember->nama : (is_scalar($value) ? $value : '');
    @endphp
    <div class="member-combobox" data-member-combobox>
    <input type="text" data-member-search value="{{ $memberDisplayValue }}" placeholder="Cari anggota atau ketik nama..." autocomplete="off" aria-label="{{ $column['label'] }}" role="combobox" aria-autocomplete="list" aria-expanded="false">
    <input type="hidden" name="{{ $name }}" data-member-value value="{{ is_scalar($value) ? $value : '' }}">
    <div class="member-combobox-options" data-member-options role="listbox" hidden>
        @foreach ($members as $memberOption)
            @php $memberValue = $memberOption->nama . ' (' . $memberOption->nik . ')'; @endphp
            <button type="button" class="member-combobox-option" data-member-option data-value="{{ $memberValue }}" data-label="{{ $memberOption->nik }} - {{ $memberOption->nama }}" role="option">{{ $memberOption->nik }} - {{ $memberOption->nama }}</button>
        @endforeach
    </div>
    </div>
@else
    <input type="{{ $column['type'] }}" name="{{ $name }}" value="{{ $value }}" aria-label="{{ $column['label'] }}" @if ($column['type'] === 'number') step="any" @endif>
@endif
