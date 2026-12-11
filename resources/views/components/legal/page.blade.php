@props(['title', 'sections' => []])
{{-- Frame for the Terms of Service and Privacy Policy: title, date, contents, readable text. --}}
<x-layouts.public :title="$title">
    <article class="mx-auto max-w-3xl">
        <header class="border-b border-line pb-6">
            <h1 class="font-display text-3xl font-medium tracking-tight text-brand-950 sm:text-4xl">{{ $title }}</h1>
            <p class="mt-2 text-sm text-ink-muted">{{ __('legal.updated', ['date' => \Carbon\CarbonImmutable::parse(config('legal.updated'))->translatedFormat('d F Y')]) }}</p>
            @if (app()->getLocale() !== 'en')
                <p class="mt-3 rounded-lg border border-gold-200 bg-gold-50 px-3 py-2 text-sm text-gold-700">{{ __('legal.english_note') }}</p>
            @endif
        </header>

        @if ($sections)
            <nav class="mt-6 rounded-xl border border-line bg-surface p-5" aria-label="{{ __('legal.contents') }}">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-subtle">{{ __('legal.contents') }}</p>
                <ol class="mt-3 grid gap-x-6 gap-y-1.5 text-sm sm:grid-cols-2">
                    @foreach ($sections as $id => $heading)
                        <li><a href="#{{ $id }}" class="text-brand-700 hover:underline">{{ $loop->iteration }}. {{ $heading }}</a></li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <div class="mt-8 space-y-4 leading-relaxed text-ink [&_a]:font-medium [&_a]:text-brand-700 [&_a:hover]:underline [&_h2]:scroll-mt-6 [&_h2]:pt-6 [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-medium [&_h2]:text-brand-950 [&_li]:pl-1 [&_strong]:font-semibold [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-6">
            {{ $slot }}
        </div>
    </article>
</x-layouts.public>
