@props(['name', 'options' => [], 'placeholder' => null])

<select id="{{ $attributes->get('id', $name) }}" name="{{ $name }}"
    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes->except('id')->class(['control pr-8', 'control-invalid' => $errors->has($name)]) }}>
    @if ($placeholder !== null)
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach ($options as $value => $label)
        <option value="{{ $value }}">{{ $label }}</option>
    @endforeach
</select>
