@php($x = $this->exam)
@php($fmt = [\App\Modules\Madrasa\Examinations\Services\MarksService::class, 'fmt'])
<div>
    <x-ui.page-header :title="__('madrasa.results.title').' · '.$this->division->label()" :subtitle="$x->name">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.exams.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.exams.title') }}</a> /
            <a href="{{ route('madrasa.exams.show', $x) }}" wire:navigate class="hover:text-ink">{{ $x->name }}</a> /
        </x-slot:breadcrumbs>
        @if ($editable)
            @can('exams.manage')
                <x-ui.button icon="calculator" wire:click="compute" loading="compute">{{ __('madrasa.results.compute') }}</x-ui.button>
            @endcan
        @endif
    </x-ui.page-header>

    @if ($this->cards->isEmpty())
        <x-ui.alert tone="info" class="mb-4">{{ $editable ? __('madrasa.results.not_computed_help') : __('madrasa.results.not_computed') }}</x-ui.alert>
    @endif

    <x-ui.card :padded="false">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-line bg-surface-warm/60 text-xs text-ink-muted">
                    <tr>
                        <th class="px-3 py-2 text-left">{{ __('madrasa.students.roll') }}</th>
                        <th class="px-3 py-2 text-left">{{ __('residents.fields.full_name') }}</th>
                        @foreach ($this->subjects as $es)
                            <th class="px-2 py-2 text-right" title="{{ __('madrasa.marks.max_pass', ['max' => $fmt($es->max_marks), 'pass' => $fmt($es->pass_marks)]) }}">{{ $es->subject->name }}</th>
                        @endforeach
                        <th class="px-2 py-2 text-right">{{ __('madrasa.results.total') }}</th>
                        <th class="px-2 py-2 text-right">%</th>
                        <th class="px-2 py-2">{{ __('madrasa.grades.grade') }}</th>
                        <th class="px-2 py-2">{{ __('madrasa.results.result') }}</th>
                        <th class="px-2 py-2 text-right">{{ __('madrasa.results.rank') }}</th>
                        <th class="px-2 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($this->enrollments as $e)
                        @php($card = $this->cards->get($e->id))
                        @php($own = $this->marks->get($e->id, collect()))
                        <tr wire:key="r-{{ $e->id }}">
                            <td class="px-3 py-2 font-mono text-xs">{{ $e->roll_number }}</td>
                            <td class="px-3 py-2 font-medium">{{ $e->student->resident->full_name }}</td>
                            @foreach ($this->subjects as $es)
                                @php($m = $own->get($es->id))
                                <td @class(['px-2 py-2 text-right tabular', 'text-danger-700 font-semibold' => $m && ($m->is_absent || bccomp((string) $m->marks_obtained, (string) $es->pass_marks, 2) < 0)])>
                                    {{ $m ? ($m->is_absent ? __('madrasa.marks.absent_short') : $fmt($m->marks_obtained)) : '—' }}
                                </td>
                            @endforeach
                            <td class="px-2 py-2 text-right font-semibold tabular">{{ $card ? $fmt($card->total_obtained).'/'.$fmt($card->total_max) : '—' }}</td>
                            <td class="px-2 py-2 text-right tabular">{{ $card?->percentage ?? '—' }}</td>
                            <td class="px-2 py-2 text-center">{{ $card?->grade ?? '—' }}</td>
                            <td class="px-2 py-2">@if ($card)<x-ui.badge :enum="$card->result" />@endif</td>
                            <td class="px-2 py-2 text-right font-semibold">{{ $card?->rank ?? '—' }}</td>
                            <td class="px-2 py-2 whitespace-nowrap">
                                @if ($card)
                                    @foreach (config('app.supported_locales') as $code => $label)
                                        <a href="{{ route('madrasa.report-cards.pdf', ['reportCard' => $card, 'locale' => $code]) }}" target="_blank" class="text-xs text-brand-700 hover:underline">{{ strtoupper($code) }}</a>
                                    @endforeach
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="99"><x-ui.empty-state compact icon="graduation-cap" :title="__('madrasa.students.none_in_division')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    @if ($this->cards->isNotEmpty())
        <x-ui.card :title="__('madrasa.results.remarks')" class="mt-6">
            <form wire:submit="saveRemarks" class="space-y-3">
                @foreach ($this->enrollments as $e)
                    @php($card = $this->cards->get($e->id))
                    @continue(! $card)
                    <div class="grid gap-2 sm:grid-cols-[12rem_1fr_1fr] sm:items-center" wire:key="rm-{{ $card->id }}">
                        <p class="text-sm font-medium">{{ $e->roll_number }}. {{ $e->student->resident->full_name }}</p>
                        <input type="text" wire:model="teacherRemarks.{{ $card->id }}" @disabled(! $editable) maxlength="500" class="control text-sm" placeholder="{{ __('madrasa.results.teacher_remarks') }}">
                        <input type="text" wire:model="principalRemarks.{{ $card->id }}" @disabled(! $editable || ! auth()->user()->can('results.principal_remarks')) maxlength="500" class="control text-sm" placeholder="{{ __('madrasa.results.principal_remarks') }}">
                    </div>
                @endforeach
                @if ($editable)
                    <div class="flex justify-end"><x-ui.button type="submit" loading="saveRemarks">{{ __('common.actions.save') }}</x-ui.button></div>
                @endif
            </form>
        </x-ui.card>
    @endif
</div>
