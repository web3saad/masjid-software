{{-- Wide tables scroll inside their own container; the page itself never scrolls sideways. --}}
<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="min-w-full divide-y divide-line text-sm">
        @isset($head)
            <thead class="bg-surface-warm">
                <tr>{{ $head }}</tr>
            </thead>
        @endisset
        <tbody class="divide-y divide-line bg-surface">
            {{ $slot }}
        </tbody>
    </table>
</div>
