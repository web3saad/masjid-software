@props(['sortable' => null, 'sortBy' => null, 'sortDirection' => 'asc', 'align' => 'left'])

<th scope="col" {{ $attributes->merge(['class' => 'whitespace-nowrap px-4 py-2.5 text-xs font-semibold text-ink-muted '.($align === 'right' ? 'text-right' : 'text-left')]) }}>
    @if ($sortable)
        <button type="button" wire:click="sort('{{ $sortable }}')" class="inline-flex items-center gap-1 hover:text-ink">
            {{ $slot }}
            @if ($sortBy === $sortable)
                <x-ui.icon :name="$sortDirection === 'asc' ? 'chevron-up' : 'chevron-down'" class="size-3.5 text-brand-700" />
            @else
                <x-ui.icon name="chevrons-up-down" class="size-3.5 opacity-40" />
            @endif
        </button>
    @else
        {{ $slot }}
    @endif
</th>
