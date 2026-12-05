{{--
    Searchable record picker. The Livewire component must expose a #[Json] method:
    <x-form.lookup name="household_id" method="lookupHouseholds" :label="$household?->code" />
--}}
@props(['name', 'method', 'label' => '', 'placeholder' => null, 'extra' => null])

<div x-data="lookup({ method: @js($method), model: @js($name), label: @js((string) $label), extra: @js($extra) })" class="relative" @click.outside="open = false">
    <template x-if="label">
        <div class="control flex items-center justify-between gap-2">
            <span class="truncate" x-text="label"></span>
            <button type="button" @click="clear()" class="shrink-0 rounded p-0.5 text-ink-subtle hover:text-ink" aria-label="{{ __('common.actions.clear') }}">
                <x-ui.icon name="x" class="size-4" />
            </button>
        </div>
    </template>
    <template x-if="!label">
        <div class="relative">
            <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-subtle" />
            <input type="search" id="{{ $name }}" x-model="term" @input.debounce.300ms="search()" @focus="results.length && (open = true)"
                   @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="choose()" @keydown.escape="open = false"
                   placeholder="{{ $placeholder ?? __('common.labels.type_to_search') }}" autocomplete="off"
                   @class(['control pl-9', 'control-invalid' => $errors->has($name)])>
        </div>
    </template>
    <div x-show="open" x-cloak class="absolute z-30 mt-1 max-h-72 w-full overflow-y-auto rounded-md border border-line bg-surface shadow-pop">
        <template x-for="(result, i) in results" :key="result.id">
            <button type="button" @click="pick(result)" @mouseenter="active = i" :class="active === i ? 'bg-surface-warm' : ''" class="block w-full px-3 py-2 text-left">
                <span class="block truncate text-sm text-ink" x-text="result.label"></span>
                <span class="block truncate text-xs text-ink-muted" x-text="result.sub"></span>
            </button>
        </template>
        <p x-show="!loading && results.length === 0" class="px-3 py-2 text-xs text-ink-muted">{{ __('common.labels.no_matches') }}</p>
    </div>
</div>
