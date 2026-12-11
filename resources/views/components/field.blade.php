@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'autocomplete' => null])
<label for="{{ $name }}">{{ $label }}</label>
<input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ old($name, $value) }}" @endif @required($required) @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif {{ $attributes }}>
@if($hint)<div class="muted">{{ $hint }}</div>@endif
@error($name)<div class="error">{{ $message }}</div>@enderror
