<div>
    <x-ui.page-header :title="__('events.page_title')" :subtitle="__('events.subtitle')">
        <x-ui.button icon="megaphone" wire:click="create">{{ __('events.announcements.create') }}</x-ui.button>
    </x-ui.page-header>

    @include('events.tabs')

    <x-ui.card :padded="false">
        <ul class="divide-y divide-line">
            @forelse ($this->announcements as $a)
                @php($live = $a->published_at && $a->published_at->isPast() && (! $a->expires_at || $a->expires_at->isFuture()))
                <li class="flex items-start gap-4 px-5 py-3" wire:key="a-{{ $a->id }}">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-ink">
                            @if ($a->is_pinned)<x-ui.icon name="pin" class="mr-1 inline size-3.5 text-brand-700" />@endif
                            {{ $a->title }}
                        </p>
                        <p class="mt-0.5 line-clamp-2 text-sm text-ink-muted">{{ $a->body }}</p>
                        <p class="mt-1 text-xs text-ink-subtle">
                            {{ $a->audience->label() }} · {{ $a->creator?->name }}
                            @if ($a->published_at) · {{ $a->published_at->translatedFormat('d M Y') }}@endif
                            @if ($a->expires_at) · {{ __('events.announcements.until', ['date' => $a->expires_at->translatedFormat('d M Y')]) }}@endif
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <x-ui.badge :tone="$live ? 'success' : 'neutral'">{{ $live ? __('events.announcements.live') : ($a->published_at ? __('events.announcements.expired') : __('events.announcements.draft')) }}</x-ui.badge>
                        <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $a->id }})">{{ __('common.actions.edit') }}</x-ui.button>
                        <x-ui.confirm action="delete" :params="[$a->id]" button-variant="ghost" size="sm" icon="trash-2" :title="__('events.delete_title')" :message="__('events.delete_text')"><span class="sr-only">{{ __('common.actions.delete') }}</span></x-ui.confirm>
                    </div>
                </li>
            @empty
                <li><x-ui.empty-state icon="megaphone" :title="__('events.announcements.empty')" /></li>
            @endforelse
        </ul>
        {{ $this->announcements->links() }}
    </x-ui.card>

    <x-ui.modal wire:model="editing" :title="$editingId ? __('events.announcements.edit') : __('events.announcements.create')" max-width="lg">
        @if ($form !== [])
            <div class="space-y-4">
                <x-form.field :label="__('events.fields.title')" for="form.title" required>
                    <x-form.input name="form.title" wire:model="form.title" />
                </x-form.field>
                <x-form.field :label="__('events.announcements.body')" for="form.body" required>
                    <x-form.textarea name="form.body" wire:model="form.body" rows="4" />
                </x-form.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field :label="__('events.announcements.audience')" for="form.audience" required>
                        <x-form.select name="form.audience" wire:model="form.audience" :options="\App\Modules\Events\Enums\AnnouncementAudience::options()" />
                    </x-form.field>
                    <x-form.field :label="__('events.announcements.expires_on')" for="form.expires_on">
                        <x-form.input name="form.expires_on" type="date" wire:model="form.expires_on" min="{{ now()->toDateString() }}" />
                    </x-form.field>
                </div>
                <x-form.checkbox name="form.publish" wire:model="form.publish" :label="__('events.announcements.publish')" />
                <x-form.checkbox name="form.is_pinned" wire:model="form.is_pinned" :label="__('events.announcements.pin')" />
            </div>
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('editing', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="save" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
