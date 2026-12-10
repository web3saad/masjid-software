<div>
    <x-ui.page-header :title="__('reports.title')" :subtitle="__('reports.subtitle.'.$group)" />

    {{-- Phones: a plain list. Larger screens: cards. --}}
    <div class="overflow-hidden rounded-lg border border-line bg-surface shadow-xs sm:hidden">
        <ul class="divide-y divide-line">
            @forelse ($reports as $key => $report)
                <li wire:key="repm-{{ $key }}">
                    <a href="{{ route('reports.show', $key) }}" wire:navigate class="flex min-h-14 items-center gap-3 px-4 py-3 active:bg-surface-warm">
                        <x-ui.icon name="file-chart-column" class="size-5 shrink-0 text-brand-700" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-base font-medium text-ink">{{ $report->title() }}</span>
                            <span class="block truncate text-xs text-ink-subtle">{{ $report->description() }}</span>
                        </span>
                        <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-ink-subtle" />
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state icon="file-chart-column" :title="__('reports.none')" /></li>
            @endforelse
        </ul>
    </div>

    <div class="hidden gap-4 sm:grid sm:grid-cols-2 lg:grid-cols-3">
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
