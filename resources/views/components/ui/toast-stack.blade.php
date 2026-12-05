@php($initial = session()->has('toast') ? [session('toast')] : [])

<div x-data="toastStack(@js($initial))" @toast.window="push($event.detail)"
     class="no-print pointer-events-none fixed inset-x-0 bottom-0 z-[70] flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6"
     aria-live="polite">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition.opacity class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border bg-surface px-4 py-3 shadow-pop"
             :class="{
                'border-brand-200': toast.type === 'success',
                'border-danger-100': toast.type === 'danger',
                'border-warning-100': toast.type === 'warning',
                'border-info-100': toast.type === 'info',
             }">
            <span class="mt-0.5 shrink-0" :class="{
                'text-brand-700': toast.type === 'success',
                'text-danger-700': toast.type === 'danger',
                'text-warning-700': toast.type === 'warning',
                'text-info-700': toast.type === 'info',
            }">
                <x-ui.icon name="circle-check" class="size-4" x-show="toast.type === 'success'" />
                <x-ui.icon name="circle-alert" class="size-4" x-show="toast.type === 'danger'" />
                <x-ui.icon name="triangle-alert" class="size-4" x-show="toast.type === 'warning'" />
                <x-ui.icon name="info" class="size-4" x-show="toast.type === 'info'" />
            </span>
            <p class="flex-1 text-sm text-ink" x-text="toast.message"></p>
            <button type="button" @click="dismiss(toast.id)" class="shrink-0 rounded p-0.5 text-ink-subtle hover:text-ink" aria-label="{{ __('common.actions.close') }}">
                <x-ui.icon name="x" class="size-4" />
            </button>
        </div>
    </template>
</div>
