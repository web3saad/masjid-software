@props(['name', 'rows' => 3])

<textarea id="{{ $attributes->get('id', $name) }}" name="{{ $name }}" rows="{{ $rows }}"
    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes->except('id')->class(['control', 'control-invalid' => $errors->has($name)]) }}></textarea>
