@props(['name', 'type' => 'text'])

<input type="{{ $type }}" id="{{ $attributes->get('id', $name) }}" name="{{ $name }}"
    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes->except('id')->class(['control', 'control-invalid' => $errors->has($name)]) }}>
