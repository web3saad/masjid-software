@php($date = $this->safeDate())
<div>
    <x-ui.page-header :title="__('madrasa.attendance.title')" :subtitle="__('madrasa.attendance.subtitle')">
        <input type="date" wire:model.live="date" max="{{ now()->toDateString() }}" class="control w-auto" aria-label="{{ __('common.labels.date') }}">
    </x-ui.page-header>

    @if ($this->divisions->isEmpty())
        <x-ui.card><x-ui.empty-state icon="clipboard-check" :title="__('madrasa.attendance.no_divisions')" /></x-ui.card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->divisions as $d)
                <x-ui.card wire:key="d-{{ $d->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-ink">{{ $d->label() }}</p>
                            <p class="text-xs text-ink-muted">{{ $d->students_count }} {{ __('madrasa.classes.students_short') }}</p>
                        </div>
                    </div>
                    <div class="mt-4 space-y-2">
                        @for ($s = 1; $s <= $sessions; $s++)
                            @php($sheet = $this->sheets->get($d->id)?->firstWhere('session', $s))
                            <a href="{{ route('madrasa.attendance.sheet', ['division' => $d, 'date' => $date, 'session' => $s]) }}" wire:navigate
                               class="flex items-center justify-between rounded-md border border-line px-3 py-2 text-sm hover:bg-surface-warm">
                                <span>@if ($sessions > 1){{ __('madrasa.attendance.session', ['n' => $s]) }} · @endif
                                    @if ($sheet)
                                        <span class="text-brand-700">{{ __('madrasa.attendance.marked', ['present' => $sheet->present_count, 'absent' => $sheet->absent_count]) }}</span>
                                    @else
                                        <span class="text-warning-700">{{ __('madrasa.attendance.not_marked') }}</span>
                                    @endif
                                </span>
                                <x-ui.icon name="chevron-right" class="size-4 text-ink-subtle" />
                            </a>
                        @endfor
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
