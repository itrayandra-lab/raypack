@props(['attribute', 'value' => null, 'namePrefix' => 'attributes'])

@php
    $id = "attr_{$attribute->id}";
    $fieldName = "{$namePrefix}[{$attribute->code}]";
@endphp

<div class="form-group">
    <label for="{{ $id }}">{{ $attribute->name }} @if($attribute->description) <small class="text-muted">({{ $attribute->description }})</small> @endif</label>
    
    @if($attribute->data_type === 'boolean')
        <div class="checkbox checkbox-primary">
            <input id="{{ $id }}" type="checkbox" name="{{ $fieldName }}" value="1" {{ $value == '1' ? 'checked' : '' }}>
            <label for="{{ $id }}"> Ya / Tidak </label>
        </div>
        
    @elseif($attribute->data_type === 'text')
        <input type="text" id="{{ $id }}" name="{{ $fieldName }}" class="form-control" value="{{ $value }}" placeholder="Enter {{ $attribute->name }}">
        
    @elseif($attribute->data_type === 'number')
        <input type="number" id="{{ $id }}" name="{{ $fieldName }}" class="form-control" value="{{ $value }}" step="any">
        
    @elseif($attribute->data_type === 'option')
        <select id="{{ $id }}" name="{{ $fieldName }}" class="form-control select2">
            <option value="">Select Option</option>
            {{-- For options, the specific list can be handled here or via another master table in future --}}
            {{-- Defaulting to a simple text dropdown for now if no options defined --}}
        </select>
    @endif
</div>
