<div>
    <x-ui.page-header :title="$report->title()" :subtitle="$report->description()">
        <x-slot:breadcrumbs>
            <a href="{{ $back }}" wire:navigate class="hover:text-ink">{{ __('reports.title') }}</a> /
        </x-slot:breadcrumbs>
        <x-ui.button variant="secondary" icon="download" :href="route('reports.download', ['report' => $report->key(), 'format' => 'csv', 'f' => $filters])">{{ __('reports.csv') }}</x-ui.button>
        <x-ui.button variant="secondary" icon="printer" :href="route('reports.download', ['report' => $report->key(), 'format' => 'print', 'f' => $filters, 'locale' => app()->getLocale()])" target="_blank">{{ __('reports.print') }}</x-ui.button>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        @if ($report->filters())
            <x-ui.filter-bar>
                @foreach ($report->filters() as $name => $def)
                    <label class="flex items-center gap-2 text-xs text-ink-muted">
                        <span>{{ $def['label'] }}</span>
                        @if ($def['type'] === 'select')
                            <select wire:model.live="filters.{{ $name }}" class="control w-auto">
                                @foreach ($def['options'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="{{ $def['type'] }}" wire:model.live.debounce.500ms="filters.{{ $name }}" class="control w-auto">
                        @endif
                    </label>
                @endforeach
            </x-ui.filter-bar>
        @endif

        <div class="overflow-x-auto" wire:loading.class="opacity-60">
            <table class="w-full text-sm">
                <thead class="border-b border-line bg-surface-warm/60 text-xs text-ink-muted">
                    <tr>
                        @foreach ($report->columns() as $i => $col)
                            <th @class(['px-3 py-2 font-semibold', 'text-right' => in_array($i, $numeric, true), 'text-left' => ! in_array($i, $numeric, true)])>{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($preview as $row)
                        <tr>
                            @foreach ($row as $i => $cell)
                                <td @class(['px-3 py-2', 'text-right tabular' => in_array($i, $numeric, true)])>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report->columns()) }}"><x-ui.empty-state compact icon="file-search" :title="__('reports.empty')" /></td></tr>
                    @endforelse
                </tbody>
                @if ($totals)
                    <tfoot class="border-t-2 border-line font-semibold">
                        <tr>
                            @foreach ($totals as $i => $cell)
                                <td @class(['px-3 py-2', 'text-right tabular' => in_array($i, $numeric, true)])>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <p class="border-t border-line px-5 py-2 text-xs text-ink-muted">
            {{ __('reports.row_count', ['count' => $total]) }}
            @if ($total > count($preview)) · {{ __('reports.preview_limited', ['limit' => count($preview)]) }}@endif
        </p>
    </x-ui.card>
</div>
