@props(['name', 'label', 'options', 'value' => null])
<label for="{{ $name }}">{{ $label }}</label>
<select id="{{ $name }}" name="{{ $name }}" {{ $attributes }}>
    @foreach ($options as $key => $text)
        <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
    @endforeach
</select>
@error($name)<div class="error">{{ $message }}</div>@enderror
