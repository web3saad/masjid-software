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
                {{-- Phones: each grade as a small card. Larger screens: the table below. --}}
                <div class="divide-y divide-line md:hidden">
                    @foreach ($bands as $i => $band)
                        <div wire:key="bandm-{{ $i }}" class="space-y-2 px-4 py-3">
                            <div class="grid grid-cols-3 gap-2">
                                <label class="text-xs text-ink-muted">{{ __('madrasa.grades.grade') }}<input type="text" maxlength="5" wire:model="bands.{{ $i }}.grade" @disabled($this->scale?->is_locked) class="control mt-1"></label>
                                <label class="text-xs text-ink-muted">{{ __('madrasa.grades.from') }} %<input type="number" step="0.01" inputmode="decimal" wire:model="bands.{{ $i }}.min_percentage" @disabled($this->scale?->is_locked) class="control mt-1"></label>
                                <label class="text-xs text-ink-muted">{{ __('madrasa.grades.to') }} %<input type="number" step="0.01" inputmode="decimal" wire:model="bands.{{ $i }}.max_percentage" @disabled($this->scale?->is_locked) class="control mt-1"></label>
                            </div>
                            <div class="flex items-center justify-between">
                                <label class="flex items-center gap-2 text-sm text-ink"><input type="checkbox" wire:model="bands.{{ $i }}.is_passing" class="accent-brand-700" @disabled($this->scale?->is_locked)>{{ __('madrasa.grades.passing') }}</label>
                                @unless ($this->scale?->is_locked)<x-ui.button size="sm" variant="ghost" icon="x" wire:click="removeBand({{ $i }})">{{ __('common.actions.remove') }}</x-ui.button>@endunless
                            </div>
                        </div>
                    @endforeach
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
