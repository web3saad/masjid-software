@inject('settings', 'App\Core\Settings\Settings')
<x-layouts.print :title="__('madrasa.students.id_cards')">
    <x-slot:meta>
        <p class="font-semibold text-ink">{{ $division->label() }}</p>
        <p>{{ $division->academicYear->name }}</p>
    </x-slot:meta>

    <div class="grid grid-cols-2 gap-4">
        @forelse ($enrollments as $e)
            @php($s = $e->student)
            <div class="break-inside-avoid rounded-lg border-2 border-brand-700 p-3">
                <p class="mb-2 border-b border-line pb-1 text-center text-xs font-bold text-brand-800">{{ $settings->localized('org.jamaat_name') }} · {{ __('madrasa.title') }}</p>
                <div class="flex gap-3">
                    @if ($s->resident->photo)
                        <img src="{{ route('files.show', $s->resident->photo) }}" alt="" class="size-20 rounded border border-line object-cover">
                    @else
                        <div class="flex size-20 items-center justify-center rounded border border-line text-2xl font-bold text-ink-subtle">{{ mb_substr($s->resident->full_name, 0, 1) }}</div>
                    @endif
                    <div class="min-w-0 text-xs leading-5">
                        <p class="text-sm font-bold text-ink">{{ $s->resident->full_name }}</p>
                        <p>{{ __('madrasa.classes.division') }}: <span class="font-semibold">{{ $division->label() }}</span></p>
                        <p>{{ __('madrasa.students.roll') }}: <span class="font-semibold">{{ $e->roll_number }}</span></p>
                        <p>{{ __('madrasa.students.code') }}: <span class="font-mono font-semibold">{{ $s->code }}</span></p>
                        @if ($s->resident->date_of_birth)<p>{{ __('residents.fields.date_of_birth') }}: {{ $s->resident->date_of_birth->format('d/m/Y') }}</p>@endif
                        @if ($s->guardian_mobile)<p>{{ __('madrasa.students.guardian_mobile') }}: {{ $s->guardian_mobile }}</p>@endif
                    </div>
                </div>
            </div>
        @empty
            <p class="col-span-2 text-center text-ink-muted">{{ __('madrasa.students.none_in_division') }}</p>
        @endforelse
    </div>
</x-layouts.print>
