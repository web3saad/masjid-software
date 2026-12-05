{{-- Translated Livewire pagination (replaces livewire::tailwind). --}}
@php($scrollTo = isset($scrollTo) ? $scrollTo : 'body')

<div>
    @if ($paginator->hasPages() || $paginator->total() > 0)
        <nav role="navigation" aria-label="{{ __('common.pagination.label') }}" class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3">
            <p class="text-xs text-ink-muted">
                {{ __('common.pagination.showing', ['from' => $paginator->firstItem() ?? 0, 'to' => $paginator->lastItem() ?? 0, 'total' => $paginator->total()]) }}
            </p>

            @if ($paginator->hasPages())
                <div class="flex items-center gap-1">
                    <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
                            @disabled($paginator->onFirstPage())
                            class="inline-flex items-center gap-1 rounded-md border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-medium text-ink hover:bg-surface-warm disabled:cursor-not-allowed disabled:opacity-50">
                        <x-ui.icon name="chevron-left" class="size-3.5" /> {{ __('common.pagination.previous') }}
                    </button>
                    <span class="px-2 text-xs text-ink-muted tabular">{{ __('common.pagination.page_of', ['page' => $paginator->currentPage(), 'pages' => $paginator->lastPage()]) }}</span>
                    <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
                            @disabled(! $paginator->hasMorePages())
                            class="inline-flex items-center gap-1 rounded-md border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-medium text-ink hover:bg-surface-warm disabled:cursor-not-allowed disabled:opacity-50">
                        {{ __('common.pagination.next') }} <x-ui.icon name="chevron-right" class="size-3.5" />
                    </button>
                </div>
            @endif
        </nav>
    @endif
</div>
