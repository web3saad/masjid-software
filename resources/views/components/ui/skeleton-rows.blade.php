@props(['rows' => 5, 'columns' => 4])

@for ($r = 0; $r < $rows; $r++)
    <tr aria-hidden="true">
        @for ($c = 0; $c < $columns; $c++)
            <td class="px-4 py-3.5"><div class="h-3 animate-pulse rounded bg-line" style="width: {{ [70, 45, 60, 35, 55][($r + $c) % 5] }}%"></div></td>
        @endfor
    </tr>
@endfor
