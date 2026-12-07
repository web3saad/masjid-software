<div>
    <x-ui.page-header :title="__('madrasa.academics_title')" :subtitle="__('madrasa.subjects.subtitle')">
        <x-ui.button icon="plus" wire:click="editSubject">{{ __('madrasa.subjects.add') }}</x-ui.button>
    </x-ui.page-header>

    @include('madrasa.academics.tabs')

    <div class="grid gap-6 lg:grid-cols-5">
        <x-ui.card :title="__('madrasa.subjects.all')" :padded="false" class="lg:col-span-2">
            <ul class="divide-y divide-line">
                @foreach ($this->subjects as $s)
                    <li class="flex items-center gap-3 px-5 py-2.5 text-sm" wire:key="s-{{ $s->id }}">
                        <span class="w-20 font-mono text-xs text-ink-muted">{{ $s->code }}</span>
                        <span @class(['min-w-0 flex-1 truncate', 'text-ink-subtle line-through' => ! $s->is_active])>{{ $s->name }}</span>
                        @if ($s->is_default)<x-ui.badge>{{ __('madrasa.subjects.default') }}</x-ui.badge>@endif
                        <x-ui.button size="sm" variant="ghost" wire:click="editSubject({{ $s->id }})">{{ __('common.actions.edit') }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        <x-ui.card :title="__('madrasa.subjects.per_class')" :description="__('madrasa.subjects.per_class_help')" :padded="false" class="lg:col-span-3">
            <x-ui.filter-bar>
                <select wire:model.live="yearId" class="control w-auto" aria-label="{{ __('madrasa.years.name') }}">
                    @foreach ($this->options['years'] as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
                <select wire:model.live="classId" class="control w-auto" aria-label="{{ __('madrasa.classes.class') }}">
                    @foreach ($this->options['classes'] as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
            </x-ui.filter-bar>

            @if ($yearId && $classId)
                <form wire:submit="saveMarks">
                    <x-ui.table>
                        <x-slot:head>
                            <x-ui.th>{{ __('madrasa.subjects.name') }}</x-ui.th>
                            <x-ui.th class="w-28">{{ __('madrasa.subjects.max_marks') }}</x-ui.th>
                            <x-ui.th class="w-28">{{ __('madrasa.subjects.pass_marks') }}</x-ui.th>
                            <x-ui.th class="w-10"></x-ui.th>
                        </x-slot:head>
                        @forelse ($this->classSubjects as $cs)
                            <tr wire:key="cs-{{ $cs->id }}">
                                <x-ui.td>{{ $cs->subject->name }}</x-ui.td>
                                <x-ui.td><x-form.input name="marks.{{ $cs->id }}.max_marks" type="number" step="0.5" min="1" wire:model="marks.{{ $cs->id }}.max_marks" class="tabular" /></x-ui.td>
                                <x-ui.td><x-form.input name="marks.{{ $cs->id }}.pass_marks" type="number" step="0.5" min="0" wire:model="marks.{{ $cs->id }}.pass_marks" class="tabular" /></x-ui.td>
                                <x-ui.td><x-ui.button size="sm" variant="ghost" icon="x" wire:click="removeFromClass({{ $cs->id }})"><span class="sr-only">{{ __('common.actions.remove') }}</span></x-ui.button></x-ui.td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-ui.empty-state compact icon="book-open" :title="__('madrasa.subjects.none_for_class')" /></td></tr>
                        @endforelse
                    </x-ui.table>
                    <div class="flex flex-wrap items-center gap-2 border-t border-line px-5 py-3">
                        <select wire:model="addSubjectId" class="control w-auto" aria-label="{{ __('madrasa.subjects.add_to_class') }}">
                            <option value="">{{ __('madrasa.subjects.add_to_class') }}…</option>
                            @foreach ($this->subjects->where('is_active', true)->whereNotIn('id', $this->classSubjects->pluck('subject_id')) as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                        <x-ui.button size="sm" variant="secondary" icon="plus" wire:click="addToClass">{{ __('common.actions.add') }}</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" wire:click="addDefaults">{{ __('madrasa.subjects.add_defaults') }}</x-ui.button>
                        <span class="flex-1"></span>
                        @if ($this->classSubjects->isNotEmpty())
                            <x-ui.button type="submit" size="sm" loading="saveMarks">{{ __('common.actions.save') }}</x-ui.button>
                        @endif
                    </div>
                </form>
            @else
                <x-ui.empty-state compact icon="school" :title="__('madrasa.subjects.pick_class')" />
            @endif
        </x-ui.card>
    </div>

    <x-ui.modal wire:model="editing" :title="__('madrasa.subjects.subject')">
        @if ($form !== [])
            <div class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field :label="__('madrasa.subjects.code')" for="form.code" required>
                        <x-form.input name="form.code" wire:model="form.code" maxlength="20" />
                    </x-form.field>
                    <x-form.field :label="__('madrasa.subjects.sort_order')" for="form.sort_order" required>
                        <x-form.input name="form.sort_order" type="number" min="0" wire:model="form.sort_order" />
                    </x-form.field>
                </div>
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
                <x-form.checkbox name="form.is_default" wire:model="form.is_default" :label="__('madrasa.subjects.default_help')" />
                <x-form.checkbox name="form.is_active" wire:model="form.is_active" :label="__('common.labels.active')" />
            </div>
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('editing', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="saveSubject" loading="saveSubject">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
