<div>
    <x-ui.page-header :title="__('madrasa.academics_title')" :subtitle="__('madrasa.subjects.subtitle')" />

    @include('madrasa.academics.tabs')

    <x-ui.card :title="__('madrasa.subjects.per_class')" :description="__('madrasa.subjects.per_class_help')" :padded="false" class="max-w-3xl">
        <x-ui.filter-bar class="max-sm:grid max-sm:grid-cols-2">
            @if (count($this->options['years']) > 1)
            <select wire:model.live="yearId" class="control w-auto" aria-label="{{ __('madrasa.years.name') }}">
                @foreach ($this->options['years'] as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
            @endif
            <select wire:model.live="classId" class="control w-auto max-sm:col-span-2" aria-label="{{ __('madrasa.classes.class') }}">
                @foreach ($this->options['classes'] as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
        </x-ui.filter-bar>

        @if ($yearId && $classId)
            <ul class="divide-y divide-line border-t border-line">
                @forelse ($this->classSubjects as $cs)
                    <li class="flex items-center gap-2 px-4 py-3 text-base sm:px-5 sm:text-sm" wire:key="cs-{{ $cs->id }}">
                        <span class="min-w-0 flex-1 truncate font-medium text-ink">{{ $cs->subject->name }}</span>
                        <x-ui.button size="sm" variant="ghost" icon="pencil" wire:click="rename({{ $cs->subject_id }})"><span class="sr-only">{{ __('madrasa.subjects.rename') }}</span></x-ui.button>
                        <x-ui.button size="sm" variant="ghost" icon="x" wire:click="removeFromClass({{ $cs->id }})"><span class="sr-only">{{ __('common.actions.remove') }}</span></x-ui.button>
                    </li>
                @empty
                    <li><x-ui.empty-state compact icon="book-open" :title="__('madrasa.subjects.none_for_class')" /></li>
                @endforelse
            </ul>

            <form wire:submit="add" class="border-t border-line px-4 py-4 sm:px-5">
                <div class="flex flex-col items-stretch gap-2 sm:flex-row sm:items-start">
                    <div class="min-w-48 flex-1">
                        <x-form.input name="newName" wire:model="newName" list="subject-suggestions" autocomplete="off" maxlength="80" :placeholder="__('madrasa.subjects.name_placeholder')" />
                        <datalist id="subject-suggestions">
                            @foreach ($this->suggestions as $suggestion)<option value="{{ $suggestion }}">@endforeach
                        </datalist>
                    </div>
                    <x-ui.button type="submit" icon="plus" loading="add" class="justify-center">{{ __('madrasa.subjects.add') }}</x-ui.button>
                </div>
                @error('newName')<p class="mt-2 text-xs text-danger-700">{{ $message }}</p>@enderror
            </form>
        @else
            <x-ui.empty-state compact icon="school" :title="__('madrasa.subjects.pick_class')" />
        @endif
    </x-ui.card>

    <x-ui.modal wire:model="renaming" :title="__('madrasa.subjects.rename')">
        @if ($form !== [])
            <div class="space-y-4">
                <x-form.field :label="__('madrasa.subjects.name').' (English)'" for="form.name_en" required>
                    <x-form.input name="form.name_en" wire:model="form.name_en" />
                </x-form.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field :label="__('madrasa.subjects.name').' (ಕನ್ನಡ)'" for="form.name_kn">
                        <x-form.input name="form.name_kn" wire:model="form.name_kn" />
                    </x-form.field>
                    <x-form.field :label="__('madrasa.subjects.name').' (മലയാളം)'" for="form.name_ml">
                        <x-form.input name="form.name_ml" wire:model="form.name_ml" />
                    </x-form.field>
                </div>
                <p class="text-xs text-ink-muted">{{ __('madrasa.subjects.rename_help') }}</p>
            </div>
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('renaming', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="saveRename" loading="saveRename">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
