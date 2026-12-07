<div>
    <x-ui.page-header :title="__('events.page_title')" :subtitle="__('events.subtitle')">
        <x-ui.button icon="calendar-plus" wire:click="create">{{ __('events.actions.create') }}</x-ui.button>
    </x-ui.page-header>

    @include('events.tabs')

    <x-ui.card :padded="false">
        <x-ui.filter-bar>
            <select wire:model.live="view" class="control w-auto" aria-label="{{ __('events.filters.when') }}">
                <option value="upcoming">{{ __('events.filters.upcoming') }}</option>
                <option value="past">{{ __('events.filters.past') }}</option>
            </select>
            <select wire:model.live="category" class="control w-auto" aria-label="{{ __('common.labels.category') }}">
                <option value="">{{ __('welfare.filters.all_categories') }}</option>
                @foreach (\App\Modules\Events\Enums\EventCategory::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </x-ui.filter-bar>

        <ul class="divide-y divide-line" wire:loading.class="opacity-60">
            @forelse ($this->events as $e)
                <li class="flex items-start gap-4 px-5 py-3" wire:key="e-{{ $e->id }}">
                    <div class="w-14 shrink-0 rounded-md border border-line text-center">
                        <p class="bg-brand-700 py-0.5 text-[10px] font-semibold uppercase text-white">{{ $e->starts_at->translatedFormat('M') }}</p>
                        <p class="py-1 text-lg font-semibold leading-none">{{ $e->starts_at->format('d') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-ink">{{ $e->title }}</p>
                        <p class="text-xs text-ink-muted">
                            {{ $e->is_all_day ? __('events.all_day') : $e->starts_at->format('h:i A').($e->ends_at ? ' – '.$e->ends_at->format('h:i A') : '') }}
                            @if ($e->venue) · {{ $e->venue }}@endif
                        </p>
                        @if ($e->description)<p class="mt-1 line-clamp-2 text-sm text-ink-muted">{{ $e->description }}</p>@endif
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <x-ui.badge :enum="$e->category" />
                        @if ($e->status->value !== 'scheduled')<x-ui.badge :enum="$e->status" />@endif
                        <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $e->id }})">{{ __('common.actions.edit') }}</x-ui.button>
                        <x-ui.confirm action="delete" :params="[$e->id]" button-variant="ghost" size="sm" icon="trash-2" :title="__('events.delete_title')" :message="__('events.delete_text')"><span class="sr-only">{{ __('common.actions.delete') }}</span></x-ui.confirm>
                    </div>
                </li>
            @empty
                <li><x-ui.empty-state icon="calendar-days" :title="__('events.empty')" /></li>
            @endforelse
        </ul>
        {{ $this->events->links() }}
    </x-ui.card>

    <x-ui.modal wire:model="editing" :title="$editingId ? __('events.edit_title') : __('events.actions.create')" max-width="lg">
        @if ($form !== [])
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field :label="__('events.fields.title')" for="form.title" required class="sm:col-span-2">
                    <x-form.input name="form.title" wire:model="form.title" />
                </x-form.field>
                <x-form.field :label="__('common.labels.category')" for="form.category" required>
                    <x-form.select name="form.category" wire:model="form.category" :options="\App\Modules\Events\Enums\EventCategory::options()" />
                </x-form.field>
                <x-form.field :label="__('common.labels.date')" for="form.date" required>
                    <x-form.input name="form.date" type="date" wire:model="form.date" />
                </x-form.field>
                <div class="sm:col-span-2">
                    <x-form.checkbox name="form.is_all_day" wire:model.live="form.is_all_day" :label="__('events.all_day')" />
                </div>
                @unless ($form['is_all_day'])
                    <x-form.field :label="__('events.fields.start_time')" for="form.start_time" required>
                        <x-form.input name="form.start_time" type="time" wire:model="form.start_time" />
                    </x-form.field>
                    <x-form.field :label="__('events.fields.end_time')" for="form.end_time">
                        <x-form.input name="form.end_time" type="time" wire:model="form.end_time" />
                    </x-form.field>
                @endunless
                <x-form.field :label="__('events.fields.venue')" for="form.venue">
                    <x-form.input name="form.venue" wire:model="form.venue" />
                </x-form.field>
                <x-form.field :label="__('common.labels.status')" for="form.status" required>
                    <x-form.select name="form.status" wire:model="form.status" :options="\App\Modules\Events\Enums\EventStatus::options()" />
                </x-form.field>
                <x-form.field :label="__('common.labels.description')" for="form.description" class="sm:col-span-2">
                    <x-form.textarea name="form.description" wire:model="form.description" rows="3" />
                </x-form.field>
            </div>
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('editing', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="save" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
