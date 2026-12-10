<div>
    <x-ui.page-header :title="__('madrasa.academics_title')" :subtitle="__('madrasa.grades.subtitle')" />

    @include('madrasa.academics.tabs')

    <div class="grid gap-4 lg:grid-cols-3 lg:gap-6">
        <x-ui.card :padded="false" class="lg:col-span-2">
            <x-ui.filter-bar>
                <select wire:model.live="scaleId" class="control w-full sm:w-auto" aria-label="{{ __('madrasa.grades.scale') }}">
                    @foreach ($this->scales as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
                @if ($this->scale?->is_default)
                    <x-ui.badge tone="success">{{ __('madrasa.subjects.default') }}</x-ui.badge>
                @elseif ($this->scale)
                    <x-ui.button size="sm" variant="ghost" wire:click="makeDefault">{{ __('madrasa.grades.make_default') }}</x-ui.button>
                @endif
                @if ($this->scale?->is_locked)<x-ui.badge tone="warning">{{ __('madrasa.grades.locked') }}</x-ui.badge>@endif
            </x-ui.filter-bar>

            <form wire:submit="save">
                {{-- Phones: one compact line per grade. Larger screens: the table below. --}}
                <div class="md:hidden">
                    <div class="grid grid-cols-[3.5rem_1fr_1fr_2rem_2rem] items-end gap-2 border-b border-line bg-surface-warm px-4 py-2 text-xs font-medium text-ink-muted">
                        <span>{{ __('madrasa.grades.grade') }}</span><span>{{ __('madrasa.grades.from') }} %</span><span>{{ __('madrasa.grades.to') }} %</span><span class="text-center">{{ __('madrasa.grades.passing') }}</span><span></span>
                    </div>
                    <div class="divide-y divide-line">
                        @foreach ($bands as $i => $band)
                            <div wire:key="bandm-{{ $i }}" class="grid grid-cols-[3.5rem_1fr_1fr_2rem_2rem] items-center gap-2 px-4 py-2">
                                <input type="text" maxlength="5" wire:model="bands.{{ $i }}.grade" @disabled($this->scale?->is_locked) aria-label="{{ __('madrasa.grades.grade') }}" class="control px-2">
                                <input type="number" step="0.01" inputmode="decimal" wire:model="bands.{{ $i }}.min_percentage" @disabled($this->scale?->is_locked) aria-label="{{ __('madrasa.grades.from') }}" class="control px-2">
                                <input type="number" step="0.01" inputmode="decimal" wire:model="bands.{{ $i }}.max_percentage" @disabled($this->scale?->is_locked) aria-label="{{ __('madrasa.grades.to') }}" class="control px-2">
                                <input type="checkbox" wire:model="bands.{{ $i }}.is_passing" class="mx-auto size-5 accent-brand-700" @disabled($this->scale?->is_locked) aria-label="{{ __('madrasa.grades.passing') }}">
                                @unless ($this->scale?->is_locked)
                                    <button type="button" wire:click="removeBand({{ $i }})" class="grid size-8 place-items-center rounded text-ink-subtle hover:text-danger-700" aria-label="{{ __('common.actions.remove') }}"><x-ui.icon name="x" class="size-4" /></button>
                                @else
                                    <span></span>
                                @endunless
                            </div>
                        @endforeach
                    </div>
                </div>
                <x-ui.table class="max-md:hidden">
                    <x-slot:head>
                        <x-ui.th class="w-24">{{ __('madrasa.grades.grade') }}</x-ui.th>
                        <x-ui.th>{{ __('madrasa.grades.from') }} %</x-ui.th>
                        <x-ui.th>{{ __('madrasa.grades.to') }} %</x-ui.th>
                        <x-ui.th>{{ __('madrasa.grades.passing') }}</x-ui.th>
                        <x-ui.th class="w-10"></x-ui.th>
                    </x-slot:head>
                    @foreach ($bands as $i => $band)
                        <tr wire:key="band-{{ $i }}">
                            <x-ui.td><x-form.input name="bands.{{ $i }}.grade" wire:model="bands.{{ $i }}.grade" maxlength="5" :disabled="$this->scale?->is_locked" /></x-ui.td>
                            <x-ui.td><x-form.input name="bands.{{ $i }}.min_percentage" type="number" step="0.01" wire:model="bands.{{ $i }}.min_percentage" :disabled="$this->scale?->is_locked" /></x-ui.td>
                            <x-ui.td><x-form.input name="bands.{{ $i }}.max_percentage" type="number" step="0.01" wire:model="bands.{{ $i }}.max_percentage" :disabled="$this->scale?->is_locked" /></x-ui.td>
                            <x-ui.td><input type="checkbox" wire:model="bands.{{ $i }}.is_passing" class="accent-brand-700" @disabled($this->scale?->is_locked) aria-label="{{ __('madrasa.grades.passing') }}"></x-ui.td>
                            <x-ui.td>@unless ($this->scale?->is_locked)<x-ui.button size="sm" variant="ghost" icon="x" wire:click="removeBand({{ $i }})"><span class="sr-only">{{ __('common.actions.remove') }}</span></x-ui.button>@endunless</x-ui.td>
                        </tr>
                    @endforeach
                </x-ui.table>
                @unless ($this->scale?->is_locked)
                    <div class="flex flex-wrap items-center gap-2 border-t border-line px-4 py-3 sm:px-5">
                        <x-ui.button size="sm" variant="ghost" icon="plus" wire:click="addBand">{{ __('madrasa.grades.add_band') }}</x-ui.button>
                        <span class="flex-1"></span>
                        <x-ui.button type="submit" size="sm" loading="save">{{ __('common.actions.save') }}</x-ui.button>
                    </div>
                @endunless
            </form>
        </x-ui.card>

        <x-ui.card :title="__('madrasa.grades.new_scale')">
            <p class="mb-3 text-sm text-ink-muted">{{ __('madrasa.grades.new_scale_help') }}</p>
            <form wire:submit="createScale" class="flex gap-2">
                <x-form.input name="newScaleName" wire:model="newScaleName" :placeholder="__('common.labels.name')" />
                <x-ui.button type="submit" size="sm" loading="createScale">{{ __('common.actions.add') }}</x-ui.button>
            </form>
            @error('newScaleName')<p class="mt-1 text-xs text-danger-700">{{ $message }}</p>@enderror
        </x-ui.card>
    </div>
</div>
