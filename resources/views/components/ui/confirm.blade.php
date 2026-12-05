{{--
    A button that asks for confirmation, then calls a Livewire action.
    <x-ui.confirm action="deactivate" :title="…" :message="…" :confirm-label="…" icon="ban">Deactivate</x-ui.confirm>
--}}
@props([
    'action',
    'title',
    'message',
    'confirmLabel' => null,
    'icon' => null,
    'buttonVariant' => 'secondary',
    'tone' => 'danger',
    'params' => [],
])

<div x-data="{ open: false, run() { this.open = false; this.$wire.call(@js($action), ...@js($params)) } }" class="inline-flex">
    <x-ui.button :variant="$buttonVariant" :icon="$icon" :loading="$action" @click="open = true" {{ $attributes }}>{{ $slot }}</x-ui.button>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center" role="alertdialog" aria-modal="true" @keydown.escape.window="open = false">
        <div class="absolute inset-0 bg-ink/40" x-show="open" x-transition.opacity @click="open = false"></div>
        <div x-show="open" x-transition class="relative w-full overflow-hidden rounded-xl bg-surface shadow-pop sm:max-w-md">
            <div class="flex gap-4 px-5 py-5">
                <span @class([
                    'grid size-10 shrink-0 place-items-center rounded-full',
                    'bg-danger-50 text-danger-700' => $tone === 'danger',
                    'bg-warning-50 text-warning-700' => $tone === 'warning',
                    'bg-brand-50 text-brand-700' => $tone === 'success',
                ])>
                    <x-ui.icon :name="$tone === 'success' ? 'circle-check' : 'triangle-alert'" class="size-5" />
                </span>
                <div class="min-w-0">
                    <h2 class="text-[15px] font-semibold text-ink">{{ $title }}</h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ $message }}</p>
                </div>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line bg-surface-warm px-5 py-3">
                <x-ui.button variant="secondary" @click="open = false">{{ __('common.actions.cancel') }}</x-ui.button>
                <x-ui.button :variant="$tone === 'danger' ? 'danger' : 'primary'" @click="run()">{{ $confirmLabel ?? __('common.actions.confirm') }}</x-ui.button>
            </div>
        </div>
    </div>
</div>
