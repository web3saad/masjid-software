@php
    $icons = [
        'households' => 'house', 'residents' => 'users', 'transactions' => 'wallet', 'category-wise' => 'chart-pie',
        'outstanding-contributions' => 'calendar-clock', 'marriage-register' => 'heart-handshake', 'welfare' => 'hand-heart',
        'birth-register' => 'baby', 'death-register' => 'flower-2',
        'student-register' => 'book-open', 'monthly-attendance' => 'calendar-days', 'absentees' => 'user-x',
        'low-attendance' => 'trending-down', 'merit-list' => 'trophy', 'subject-performance' => 'chart-column',
    ];
@endphp
<div>
    <x-ui.page-header :title="__('reports.title')" :subtitle="__('reports.subtitle.'.$group)" />

    {{-- One box per report: icon on top, name underneath. --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($reports as $key => $report)
            <a href="{{ route('reports.show', $key) }}" wire:navigate wire:key="rep-{{ $key }}"
               class="group flex min-h-36 flex-col items-center justify-center gap-3 rounded-xl border border-line bg-surface p-4 text-center shadow-xs transition hover:border-brand-500 hover:bg-brand-50 active:bg-brand-50">
                <span class="grid size-14 place-items-center rounded-full bg-brand-50 text-brand-700 transition group-hover:bg-surface">
                    <x-ui.icon :name="$icons[$key] ?? 'file-chart-column'" class="size-7" />
                </span>
                <span class="text-sm font-semibold leading-tight text-ink group-hover:text-brand-800 sm:text-base">{{ $report->title() }}</span>
                <span class="hidden text-xs text-ink-muted sm:block">{{ $report->description() }}</span>
            </a>
        @empty
            <x-ui.card class="col-span-full"><x-ui.empty-state icon="file-chart-column" :title="__('reports.none')" /></x-ui.card>
        @endforelse
    </div>
</div>
