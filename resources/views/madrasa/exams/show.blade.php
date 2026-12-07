@php($x = $this->exam)
@php($S = \App\Modules\Madrasa\Examinations\Enums\ExamStatus::class)
@php($stateTone = ['none' => 'bg-surface-warm text-ink-muted', 'draft' => 'bg-warning-100 text-warning-700', 'submitted' => 'bg-brand-100 text-brand-800'])
<div>
    <x-ui.page-header :title="$x->name" :subtitle="$x->academicYear->name.' · '.$x->type->label().' · '.$x->starts_on->translatedFormat('d M').' – '.$x->ends_on->translatedFormat('d M Y')">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.exams.index') }}" wire:navigate class="hover:text-ink">{{ __('madrasa.exams.title') }}</a> /
        </x-slot:breadcrumbs>
        @can('exams.manage')
            @if (in_array($x->status, [$S::Draft, $S::Scheduled], true))
                <x-ui.button variant="secondary" icon="pencil" :href="route('madrasa.exams.edit', $x)" wire:navigate>{{ __('common.actions.edit') }}</x-ui.button>
            @endif
            @foreach ($next as $to)
                <x-ui.confirm action="moveTo" tone="success" :params="[$to]" :button-variant="$to === 'draft' || ($x->status === $S::Review && $to === 'marks_entry') ? 'secondary' : 'primary'"
                    :title="__('madrasa.exams.move_to', ['status' => $S::from($to)->label()])" :message="__('madrasa.exams.move_text.'.$to)">{{ __('madrasa.exams.actions.'.$to) }}</x-ui.confirm>
            @endforeach
        @endcan
        @can('results.publish')
            @if ($x->status === $S::Review)
                <x-ui.button icon="megaphone" wire:click="open('publish')">{{ __('madrasa.results.publish') }}</x-ui.button>
            @elseif ($x->status === $S::Published)
                <x-ui.button variant="secondary" icon="undo-2" wire:click="open('unpublish')">{{ __('madrasa.results.unpublish') }}</x-ui.button>
            @endif
        @endcan
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 text-sm">
        <x-ui.badge :enum="$x->status" />
        <span class="text-ink-muted">{{ __('madrasa.exams.status_help.'.$x->status->value) }}</span>
        @if ($x->published_at)
            <span class="text-xs text-ink-muted">· {{ __('madrasa.results.published_by', ['name' => $x->publisher?->name, 'date' => $x->published_at->translatedFormat('d M Y')]) }}</span>
        @endif
    </div>

    <div class="space-y-4">
        @forelse ($this->grid as $row)
            @php($d = $row['division'])
            <x-ui.card wire:key="g-{{ $d->id }}">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold text-ink">{{ $d->label() }} <span class="text-xs font-normal text-ink-muted">· {{ $row['students'] }} {{ __('madrasa.classes.students_short') }}</span></p>
                    @can('madrasa.reports')
                        @if (in_array($x->status, [$S::Review, $S::Published, $S::Archived], true))
                            <x-ui.button size="sm" variant="secondary" icon="award" :href="route('madrasa.results.division', ['exam' => $x, 'division' => $d])" wire:navigate>
                                {{ __('madrasa.results.title') }} @if ($row['computed'])({{ $row['computed'] }}/{{ $row['students'] }})@endif
                            </x-ui.button>
                        @endif
                    @endcan
                </div>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($row['cells'] as $c)
                        <a href="{{ route('madrasa.marks.entry', ['exam' => $x, 'division' => $d, 'subject' => $c['es']->subject_id]) }}" wire:navigate
                           class="flex items-center justify-between rounded-md border border-line px-3 py-2 text-sm hover:border-brand-500">
                            <span class="min-w-0 truncate">{{ $c['es']->subject->name }}</span>
                            <span class="ml-2 shrink-0 rounded px-1.5 py-0.5 text-[11px] font-semibold {{ $stateTone[$c['state']] }}">
                                {{ __('madrasa.marks.states.'.$c['state']) }} @if ($c['state'] === 'draft'){{ $c['entered'] }}/{{ $c['total'] }}@endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state icon="file-pen-line" :title="__('madrasa.exams.no_divisions')" /></x-ui.card>
        @endforelse
    </div>

    @can('results.publish')
        <x-ui.modal wire:model="dialog" :title="$dialog === 'unpublish' ? __('madrasa.results.unpublish') : __('madrasa.results.publish')">
            <p class="mb-4 text-sm text-ink-muted">{{ $dialog === 'unpublish' ? __('madrasa.results.unpublish_text') : __('madrasa.results.publish_text') }}</p>
            <div class="space-y-4">
                @if ($dialog === 'unpublish')
                    <x-form.field :label="__('common.labels.reason')" for="reason" required>
                        <x-form.input name="reason" wire:model="reason" />
                    </x-form.field>
                @endif
                <x-form.field :label="__('madrasa.results.your_password')" for="password" required>
                    <x-form.input name="password" type="password" wire:model="password" autocomplete="current-password" />
                </x-form.field>
            </div>
            <x-slot:footer>
                <x-ui.button variant="secondary" wire:click="$set('dialog', false)">{{ __('common.actions.cancel') }}</x-ui.button>
                @if ($dialog)
                    <x-ui.button :variant="$dialog === 'unpublish' ? 'danger' : 'primary'" wire:click="{{ $dialog }}" :loading="$dialog">{{ $dialog === 'unpublish' ? __('madrasa.results.unpublish') : __('madrasa.results.publish') }}</x-ui.button>
                @endif
            </x-slot:footer>
        </x-ui.modal>
    @endcan
</div>
