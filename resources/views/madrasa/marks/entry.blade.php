@php($fmt = [\App\Modules\Madrasa\Examinations\Services\MarksService::class, 'fmt'])
@php($es = $this->es)
@php($x = $es->examination)
<div class="mx-auto max-w-4xl">
    <x-ui.page-header :title="$es->subject->name.' · '.$this->division->label()" :subtitle="$x->name.' · '.__('madrasa.marks.max_pass', ['max' => $fmt($es->max_marks), 'pass' => $fmt($es->pass_marks)])">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.exams.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.exams.title') }}</a> /
            <a href="{{ route('madrasa.exams.show', $x) }}" wire:navigate class="hover:text-ink">{{ $x->name }}</a> /
        </x-slot:breadcrumbs>
        @if ($this->state === 'submitted' && ! in_array($x->status->value, ['published', 'archived'], true))
            @can('marks.unlock')
                <x-ui.button variant="secondary" icon="lock-open" wire:click="$set('unlocking', true)">{{ __('madrasa.marks.unlock') }}</x-ui.button>
            @endcan
        @endif
    </x-ui.page-header>

    @if ($this->state === 'submitted')
        <x-ui.alert tone="info" class="mb-4">{{ __('madrasa.marks.locked_notice') }}</x-ui.alert>
    @elseif ($x->status->value !== 'marks_entry')
        <x-ui.alert tone="warning" class="mb-4">{{ __('madrasa.marks.errors.not_open') }}</x-ui.alert>
    @endif

    <x-ui.card :padded="false">
        <x-ui.table>
            <x-slot:head>
                <x-ui.th class="w-14">{{ __('madrasa.students.roll') }}</x-ui.th>
                <x-ui.th>{{ __('residents.fields.full_name') }}</x-ui.th>
                <x-ui.th class="w-32">{{ __('madrasa.marks.marks') }} / {{ $fmt($es->max_marks) }}</x-ui.th>
                <x-ui.th class="w-20 text-center">{{ __('madrasa.marks.absent') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('madrasa.marks.remarks') }}</x-ui.th>
            </x-slot:head>
            @forelse ($this->enrollments as $e)
                <tr wire:key="m-{{ $e->id }}">
                    <x-ui.td class="font-mono text-xs">{{ $e->roll_number }}</x-ui.td>
                    <x-ui.td class="font-medium">{{ $e->student->resident->full_name }}</x-ui.td>
                    <x-ui.td>
                        <input type="number" step="0.5" min="0" max="{{ $es->max_marks }}" inputmode="decimal"
                            wire:model="rows.{{ $e->id }}.marks" @disabled(! $open || ($rows[$e->id]['absent'] ?? false))
                            class="control tabular w-24" aria-label="{{ __('madrasa.marks.marks') }} {{ $e->student->resident->full_name }}">
                    </x-ui.td>
                    <x-ui.td class="text-center">
                        <input type="checkbox" wire:model.live="rows.{{ $e->id }}.absent" @disabled(! $open) class="size-4 accent-brand-700" aria-label="{{ __('madrasa.marks.absent') }}">
                    </x-ui.td>
                    <x-ui.td class="hidden md:table-cell">
                        <input type="text" wire:model="rows.{{ $e->id }}.remarks" @disabled(! $open) maxlength="255" class="control text-xs">
                    </x-ui.td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state compact icon="graduation-cap" :title="__('madrasa.students.none_in_division')" /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    @if ($open && $this->enrollments->isNotEmpty())
        <div class="sticky bottom-0 mt-4 flex justify-end gap-2 border-t border-line bg-canvas/95 py-3">
            <x-ui.button variant="secondary" wire:click="save" loading="save" icon="save">{{ __('madrasa.marks.save_draft') }}</x-ui.button>
            <x-ui.confirm action="submit" tone="success" button-variant="primary" icon="send" :title="__('madrasa.marks.submit_title')" :message="__('madrasa.marks.submit_text')">{{ __('madrasa.marks.submit') }}</x-ui.confirm>
        </div>
    @endif

    <x-ui.modal wire:model="unlocking" :title="__('madrasa.marks.unlock')">
        <x-form.field :label="__('common.labels.reason')" for="reason" required>
            <x-form.input name="reason" wire:model="reason" />
        </x-form.field>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:click="$set('unlocking', false)">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button wire:click="unlock" loading="unlock">{{ __('madrasa.marks.unlock') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
