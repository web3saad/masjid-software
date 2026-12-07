@php($d = $this->division)
@php($S = \App\Modules\Madrasa\Attendance\Enums\AttendanceStatus::class)
@php($tones = ['present' => 'bg-brand-700 text-white', 'absent' => 'bg-danger-600 text-white', 'late' => 'bg-warning-700 text-white', 'leave' => 'bg-info-700 text-white'])
<div class="mx-auto max-w-3xl">
    <x-ui.page-header :title="$d->label()" :subtitle="\Carbon\Carbon::parse($date)->translatedFormat('l, d M Y').($sessions > 1 ? ' · '.__('madrasa.attendance.session', ['n' => $session]) : '')">
        <x-slot:breadcrumbs>
            <a href="{{ route('madrasa.attendance.index', ['date' => $date]) }}" wire:navigate class="hover:text-ink">{{ __('madrasa.attendance.title') }}</a> /
        </x-slot:breadcrumbs>
        @if ($sessions > 1)
            <select wire:model.live="session" class="control w-auto" aria-label="{{ __('madrasa.attendance.session', ['n' => '']) }}">
                @for ($s = 1; $s <= $sessions; $s++)
                    <option value="{{ $s }}">{{ __('madrasa.attendance.session', ['n' => $s]) }}</option>
                @endfor
            </select>
        @endif
    </x-ui.page-header>

    @if ($access !== 'ok')
        <x-ui.alert tone="warning" class="mb-4">{{ __('madrasa.attendance.errors.'.$access) }}</x-ui.alert>
    @elseif ($this->sheet)
        <x-ui.alert tone="info" class="mb-4">{{ __('madrasa.attendance.already_marked', ['name' => $this->sheet->marker?->name, 'time' => $this->sheet->submitted_at?->translatedFormat('d M, h:i A')]) }}</x-ui.alert>
    @endif

    <div class="mb-3 flex flex-wrap items-center gap-2 text-sm">
        @foreach ($S::cases() as $case)
            <span class="rounded-full bg-surface-warm px-2.5 py-1 text-xs">{{ $case->label() }}: <span class="font-semibold">{{ $counts[$case->value] ?? 0 }}</span></span>
        @endforeach
        @if ($access === 'ok')
            <span class="flex-1"></span>
            <x-ui.button size="sm" variant="secondary" wire:click="markAll('present')">{{ __('madrasa.attendance.all_present') }}</x-ui.button>
        @endif
    </div>

    <x-ui.card :padded="false">
        <ul class="divide-y divide-line">
            @forelse ($this->enrollments as $e)
                <li wire:key="a-{{ $e->id }}" class="px-4 py-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="w-8 text-right font-mono text-xs text-ink-muted">{{ $e->roll_number }}</span>
                        <span class="min-w-0 flex-1 font-medium text-ink">{{ $e->student->resident->full_name }}</span>
                        <div class="flex gap-1" role="radiogroup" aria-label="{{ $e->student->resident->full_name }}">
                            @foreach ($S::cases() as $case)
                                <button type="button" @disabled($access !== 'ok') wire:click="$set('statuses.{{ $e->id }}', '{{ $case->value }}')"
                                    role="radio" aria-checked="{{ ($statuses[$e->id] ?? '') === $case->value ? 'true' : 'false' }}"
                                    class="min-w-10 rounded-md px-2 py-1.5 text-xs font-semibold {{ ($statuses[$e->id] ?? '') === $case->value ? $tones[$case->value] : 'bg-surface-warm text-ink-muted' }}">
                                    {{ mb_substr($case->label(), 0, 1) }}<span class="sr-only">{{ mb_substr($case->label(), 1) }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    @if (in_array($statuses[$e->id] ?? '', ['absent', 'leave', 'late'], true))
                        <input type="text" wire:model="remarks.{{ $e->id }}" @disabled($access !== 'ok') placeholder="{{ __('madrasa.attendance.remark') }}" class="control mt-2 text-xs" maxlength="255">
                    @endif
                </li>
            @empty
                <li><x-ui.empty-state compact icon="graduation-cap" :title="__('madrasa.students.none_in_division')" /></li>
            @endforelse
        </ul>
    </x-ui.card>

    @if ($access === 'ok' && $this->enrollments->isNotEmpty())
        <div class="sticky bottom-0 mt-4 space-y-2 border-t border-line bg-canvas/95 py-3">
            @if ($needsReason)
                <x-form.input name="reason" wire:model="reason" :placeholder="__('madrasa.attendance.reason_placeholder')" />
            @endif
            <div class="flex justify-end">
                <x-ui.button wire:click="save" loading="save" icon="check">{{ __('madrasa.attendance.save') }}</x-ui.button>
            </div>
        </div>
    @endif
</div>
