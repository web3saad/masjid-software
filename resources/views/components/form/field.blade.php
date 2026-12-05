@props(['label', 'for', 'error' => null, 'hint' => null, 'required' => false])

@php($error ??= $for)

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    <label for="{{ $for }}" class="block text-xs font-medium text-ink">
        {{ $label }}
        @if ($required)<span class="text-danger-700" aria-hidden="true">*</span>@endif
    </label>
    {{ $slot }}
    @error($error)
        <p class="flex items-center gap-1 text-xs text-danger-700" id="{{ $for }}-error">
            <x-ui.icon name="circle-alert" class="size-3.5 shrink-0" /> {{ $message }}
        </p>
    @else
        @if ($hint)<p class="text-xs text-ink-muted">{{ $hint }}</p>@endif
    @enderror
</div>
