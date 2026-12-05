@props(['initials', 'size' => 'md'])

<span {{ $attributes->merge(['class' => 'grid shrink-0 place-items-center rounded-full bg-brand-100 font-semibold text-brand-800 '.($size === 'lg' ? 'size-12 text-base' : 'size-8 text-xs')]) }} aria-hidden="true">
    {{ $initials }}
</span>
