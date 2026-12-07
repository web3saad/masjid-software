<div>
    <x-ui.page-header :title="__('madrasa.results.title')" :subtitle="__('madrasa.results.subtitle')" />

    <div class="space-y-4">
        @forelse ($rows as $row)
            @php($x = $row['exam'])
            <x-ui.card wire:key="re-{{ $x->id }}">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold text-ink">{{ $x->name }}</p>
                        <p class="text-xs text-ink-muted">{{ $x->academicYear->name }} · {{ $x->type->label() }}</p>
                    </div>
                    <x-ui.badge :enum="$x->status" />
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($row['divisions'] as $d)
                        <x-ui.button size="sm" variant="secondary" :href="route('madrasa.results.division', ['exam' => $x, 'division' => $d])" wire:navigate>{{ $d->label() }}</x-ui.button>
                    @endforeach
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state icon="award" :title="__('madrasa.results.empty')" /></x-ui.card>
        @endforelse
    </div>
</div>
