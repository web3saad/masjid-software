<div>
    <x-ui.page-header :title="__('madrasa.academics_title')" :subtitle="__('madrasa.classes.subtitle')">
        <select wire:model.live="yearId" class="control w-full sm:w-auto" aria-label="{{ __('madrasa.years.name') }}">
            @foreach ($this->years as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
        </select>
        <x-ui.button icon="plus" wire:click="editClass" class="w-full justify-center sm:w-auto">{{ __('madrasa.classes.add_class') }}</x-ui.button>
    </x-ui.page-header>

    @include('madrasa.academics.tabs')

    @if ($this->years === [])
        <x-ui.alert tone="warning" class="mb-6">
            {{ __('madrasa.years.empty_help') }}
            <a href="{{ route('madrasa.academic-years') }}" wire:navigate class="font-semibold underline">{{ __('madrasa.years.title') }}</a>
        </x-ui.alert>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($this->classes as $class)
            <x-ui.card wire:key="c-{{ $class->id }}" :padded="false" :class="$class->is_active ? '' : 'opacity-60'">
                <div class="flex items-center justify-between border-b border-line px-4 py-3 sm:px-5">
                    <div>
                        <p class="font-semibold text-ink">{{ $class->name }}</p>
                        @unless ($class->is_active)<p class="text-xs text-ink-muted">{{ __('common.labels.inactive') }}</p>@endunless
                    </div>
                    <x-ui.button size="sm" variant="ghost" icon="pencil" wire:click="editClass({{ $class->id }})"><span class="sr-only">{{ __('common.actions.edit') }}</span></x-ui.button>
                </div>
                <ul class="divide-y divide-line">
                    @foreach ($class->divisions as $d)
                        <li class="flex items-center gap-3 px-4 py-3 sm:px-5" wire:key="d-{{ $d->id }}">
                            <a href="{{ route('madrasa.classes.show', $d) }}" wire:navigate class="min-w-0 flex-1">
                                <span class="block font-medium text-brand-700">{{ __('madrasa.classes.division') }} {{ $d->name }}</span>
                                <span class="block truncate text-xs text-ink-muted">{{ $d->students_count }}@if ($d->capacity)/{{ $d->capacity }}@endif {{ __('madrasa.classes.students_short') }}@if ($d->classAssignments->first()?->teacher) · {{ $d->classAssignments->first()->teacher->displayName() }}@endif</span>
                            </a>
                            <x-ui.button size="sm" variant="ghost" icon="pencil" wire:click="editDivision({{ $class->id }}, {{ $d->id }})"><span class="sr-only">{{ __('common.actions.edit') }}</span></x-ui.button>
                            <span class="max-sm:hidden"><x-ui.confirm action="deleteDivision" :params="[$d->id]" button-variant="ghost" size="sm" icon="trash-2" :title="__('madrasa.classes.delete_division')" :message="__('madrasa.classes.delete_division_text')"><span class="sr-only">{{ __('common.actions.delete') }}</span></x-ui.confirm></span>
                        </li>
                    @endforeach
                </ul>
                @if ($yearId && $class->is_active)
                    <div class="border-t border-line px-4 py-2 sm:px-5">
                        <x-ui.button size="sm" variant="ghost" icon="plus" wire:click="editDivision({{ $class->id }})">{{ __('madrasa.classes.add_division') }}</x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card class="md:col-span-2 xl:col-span-3"><x-ui.empty-state icon="school" :title="__('madrasa.classes.empty')" /></x-ui.card>
        @endforelse
    </div>

    <x-ui.modal wire:model="dialog" :title="$dialog === 'class' ? __('madrasa.classes.class') : __('madrasa.classes.division')">
        @if ($dialog === 'class')
            <div class="space-y-4">
                <x-form.field :label="__('madrasa.classes.name').' (English)'" for="form.name_en" required>
                    <x-form.input name="form.name_en" wire:model="form.name_en" placeholder="Class 1" />
                </x-form.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field :label="__('madrasa.classes.name').' (ಕನ್ನಡ)'" for="form.name_kn">
                        <x-form.input name="form.name_kn" wire:model="form.name_kn" />
                    </x-form.field>
                    <x-form.field :label="__('madrasa.classes.name').' (മലയാളം)'" for="form.name_ml">
                        <x-form.input name="form.name_ml" wire:model="form.name_ml" />
                    </x-form.field>
                </div>
                <x-form.field :label="__('madrasa.classes.level')" for="form.level" required :hint="__('madrasa.classes.level_hint')">
                    <x-form.input name="form.level" type="number" min="0" wire:model="form.level" />
                </x-form.field>
                <x-form.checkbox name="form.is_active" wire:model="form.is_active" :label="__('common.labels.active')" />
            </div>
        @elseif ($dialog === 'division')
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field :label="__('madrasa.classes.division_name')" for="form.name" required :hint="__('madrasa.classes.division_hint')">
                    <x-form.input name="form.name" wire:model="form.name" maxlength="10" />
                </x-form.field>
                <x-form.field :label="__('madrasa.classes.capacity')" for="form.capacity">
                    <x-form.input name="form.capacity" type="number" min="1" wire:model="form.capacity" />
                </x-form.field>
            </div>
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('dialog', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            @if ($dialog)
                <x-ui.button wire:click="{{ $dialog === 'class' ? 'saveClass' : 'saveDivision' }}">{{ __('common.actions.save') }}</x-ui.button>
            @endif
        </x-slot:footer>
    </x-ui.modal>
</div>
