@props(['align' => 'left'])

<td {{ $attributes->merge(['class' => 'px-4 py-3 align-middle '.($align === 'right' ? 'text-right tabular' : 'text-left')]) }}>
    {{ $slot }}
</td>
