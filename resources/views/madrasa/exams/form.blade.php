<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.exams.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.exams.title') }}</a> /
        </x-slot:breadcrumbs>
    </x-ui.page-header>

    <form wire:submit="save" class="space-y-6" x-data="dirtyForm" novalidate>
        <x-ui.card>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field :label="__('madrasa.exams.name')" for="name" required class="sm:col-span-2">
                    <x-form.input name="name" wire:model="name" :placeholder="__('madrasa.exams.name_hint')" />
                </x-form.field>
                <x-form.field :label="__('madrasa.years.name')" for="academic_year_id" required>
                    <x-form.select name="academic_year_id" wire:model.live="academic_year_id" :options="$this->options['years']" :disabled="(bool) $examId" />
                </x-form.field>
                <x-form.field :label="__('madrasa.exams.type')" for="type" required>
                    <x-form.select name="type" wire:model="type" :options="\App\Modules\Madrasa\Examinations\Enums\ExamType::options()" />
                </x-form.field>
                <x-form.field :label="__('madrasa.years.starts_on')" for="starts_on" required>
                    <x-form.input name="starts_on" type="date" wire:model="starts_on" />
                </x-form.field>
                <x-form.field :label="__('madrasa.years.ends_on')" for="ends_on" required>
                    <x-form.input name="ends_on" type="date" wire:model="ends_on" />
                </x-form.field>
                <x-form.field :label="__('madrasa.grades.scale')" for="grade_scale_id" required>
                    <x-form.select name="grade_scale_id" wire:model="grade_scale_id" :options="$this->options['scales']" />
                </x-form.field>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('madrasa.exams.classes')">
            <p class="mb-3 text-xs text-ink-muted">{{ __('madrasa.exams.classes_help') }}</p>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach ($this->options['classes'] as $c)
                    <label class="flex items-center gap-2 rounded-md border border-line px-3 py-2 text-sm {{ $c['ready'] ? '' : 'opacity-60' }}">
                        <input type="checkbox" wire:model.live="classIds" value="{{ $c['id'] }}" class="accent-brand-700" @disabled(! $c['ready'])>
                        <span>{{ $c['name'] }}</span>
                        @unless ($c['ready'])<span class="text-[11px] text-ink-subtle">({{ __('madrasa.exams.no_subjects') }})</span>@endunless
                    </label>
                @endforeach
            </div>
            @error('classIds')<p class="mt-2 text-xs text-danger-700">{{ $message }}</p>@enderror
        </x-ui.card>

        @if ($this->markRows !== [])
            <x-ui.card :title="__('madrasa.exams.marks')" :description="__('madrasa.exams.marks_help')" :padded="false">
                <x-ui.table>
                    <x-slot:head>
                        <x-ui.th>{{ __('madrasa.subjects.name') }}</x-ui.th>
                        <x-ui.th class="w-32">{{ __('madrasa.subjects.max_marks') }}</x-ui.th>
                        <x-ui.th class="w-32">{{ __('madrasa.subjects.pass_marks') }}</x-ui.th>
                    </x-slot:head>
                    @foreach ($this->markRows as $group)
                        <tr wire:key="mc-{{ $loop->index }}-{{ $group['class'] }}" class="bg-surface-muted">
                            <td colspan="3" class="px-5 py-2 text-xs font-semibold uppercase tracking-wide text-ink-muted">{{ $group['class'] }}</td>
                        </tr>
                        @foreach ($group['subjects'] as $s)
                            <tr wire:key="m-{{ $s['key'] }}">
                                <x-ui.td>{{ $s['name'] }}</x-ui.td>
                                <x-ui.td><x-form.input name="marks.{{ $s['key'] }}.max_marks" type="number" step="0.5" min="1" wire:model="marks.{{ $s['key'] }}.max_marks" class="tabular" /></x-ui.td>
                                <x-ui.td><x-form.input name="marks.{{ $s['key'] }}.pass_marks" type="number" step="0.5" min="0" wire:model="marks.{{ $s['key'] }}.pass_marks" class="tabular" /></x-ui.td>
                            </tr>
                        @endforeach
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @endif

        <div class="flex justify-end gap-2">
            <x-ui.button variant="secondary" :href="$examId ? route('madrasa.exams.show', $examId) : route('madrasa.exams.index')" wire:navigate>{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" loading="save">{{ __('common.actions.save') }}</x-ui.button>
        </div>
    </form>
</div>
