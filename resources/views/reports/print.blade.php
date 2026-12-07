<x-layouts.print :title="$report->title()" :orientation="$report->landscape() ? 'landscape' : 'portrait'">
    <x-slot:meta>
        @foreach ($report->filters() as $name => $def)
            @if (($filters[$name] ?? '') !== '')
                <p>{{ $def['label'] }}: {{ $def['type'] === 'select' ? ($def['options'][$filters[$name]] ?? $filters[$name]) : $filters[$name] }}</p>
            @endif
        @endforeach
        <p>{{ __('reports.generated', ['date' => now()->translatedFormat('d M Y, h:i A')]) }}</p>
    </x-slot:meta>

    <table class="doc-table text-xs">
        <thead>
            <tr>
                @foreach ($report->columns() as $i => $col)
                    <th @class(['text-right' => in_array($i, $numeric, true)])>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $i => $cell)
                        <td @class(['text-right' => in_array($i, $numeric, true)])>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report->columns()) }}" class="text-center">{{ __('reports.empty') }}</td></tr>
            @endforelse
        </tbody>
        @if ($totals)
            <tfoot>
                <tr class="font-semibold">
                    @foreach ($totals as $i => $cell)
                        <td @class(['text-right' => in_array($i, $numeric, true)])>{{ $cell }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>

    <x-slot:footer>{{ __('reports.row_count', ['count' => count($rows)]) }}</x-slot:footer>
</x-layouts.print>
