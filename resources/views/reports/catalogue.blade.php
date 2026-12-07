<div>
    <x-ui.page-header :title="__('reports.title')" :subtitle="__('reports.subtitle.'.$group)" />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($reports as $key => $report)
            <a href="{{ route('reports.show', $key) }}" wire:navigate wire:key="rep-{{ $key }}"
               class="group rounded-xl border border-line bg-surface p-5 shadow-xs transition hover:border-brand-500">
                <div class="mb-2 flex items-center gap-2">
                    <x-ui.icon name="file-chart-column" class="size-5 text-brand-700" />
                    <p class="font-semibold text-ink group-hover:text-brand-800">{{ $report->title() }}</p>
                </div>
                <p class="text-sm text-ink-muted">{{ $report->description() }}</p>
            </a>
        @empty
            <x-ui.card class="sm:col-span-2 lg:col-span-3"><x-ui.empty-state icon="file-chart-column" :title="__('reports.none')" /></x-ui.card>
        @endforelse
    </div>
</div>
