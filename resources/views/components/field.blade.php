@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'autocomplete' => null])
<label for="{{ $name }}">{{ $label }}</label>
<input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ old($name, $value) }}" @endif @required($required) @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes }}>
@if($hint)<div class="hint">{{ $hint }}</div>@endif
@error($name)<div class="error" id="{{ $name }}-error">{{ $message }}</div>@enderror
