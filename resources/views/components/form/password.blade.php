@props(['name'])

<div x-data="{ show: false }" class="relative">
    <input :type="show ? 'text' : 'password'" type="password" id="{{ $attributes->get('id', $name) }}" name="{{ $name }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->except('id')->class(['control pr-10', 'control-invalid' => $errors->has($name)]) }}>
    <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-subtle hover:text-ink"
            :aria-label="show ? @js(__('common.actions.hide_password')) : @js(__('common.actions.show_password'))">
        <x-ui.icon name="eye" class="size-4" x-show="!show" />
        <x-ui.icon name="eye-off" class="size-4" x-show="show" x-cloak />
    </button>
</div>
