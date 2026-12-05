{{-- Row of filters at the top of a list card. --}}
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-3 border-b border-line px-4 py-3']) }}>
    {{ $slot }}
</div>
