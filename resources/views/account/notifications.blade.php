<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="__('notifications.title')">
        @if (auth()->user()->unreadNotifications()->exists())
            <x-ui.button variant="secondary" icon="check-check" wire:click="markAllRead">{{ __('notifications.mark_all_read') }}</x-ui.button>
        @endif
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <ul class="divide-y divide-line">
            @forelse ($this->items as $n)
                <li wire:key="n-{{ $n->id }}">
                    <button type="button" wire:click="open('{{ $n->id }}')" @class(['flex w-full items-start gap-3 px-5 py-3 text-left hover:bg-surface-warm/60', 'bg-brand-50/50' => ! $n->read_at])>
                        <x-ui.icon :name="$n->data['icon'] ?? 'bell'" class="mt-0.5 size-4 shrink-0 text-brand-700" />
                        <span class="min-w-0 flex-1">
                            <span @class(['block text-sm', 'font-semibold text-ink' => ! $n->read_at, 'text-ink-muted' => $n->read_at])>{{ __('notifications.messages.'.($n->data['key'] ?? 'generic'), $n->data['params'] ?? []) }}</span>
                            <span class="text-xs text-ink-subtle">{{ $n->created_at->diffForHumans() }}</span>
                        </span>
                        @unless ($n->read_at)<span class="mt-1.5 size-2 rounded-full bg-brand-700" aria-label="{{ __('notifications.unread') }}"></span>@endunless
                    </button>
                </li>
            @empty
                <li><x-ui.empty-state icon="bell" :title="__('notifications.empty')" /></li>
            @endforelse
        </ul>
        {{ $this->items->links() }}
    </x-ui.card>
</div>
