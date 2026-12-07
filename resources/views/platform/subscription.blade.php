@php
    $email = config('landing.email');
    $wa = preg_replace('/\D+/', '', (string) config('landing.whatsapp'));
    $ends = $masjid->endsOn();
    $blocked = ! $access->allowed();
@endphp
<x-layouts.public :title="__('platform.subscription.title')">
    <div class="mx-auto max-w-2xl">
        <div class="rounded-2xl border border-line bg-surface p-6 shadow-[0_30px_80px_-40px_rgb(5_61_46/0.35)] sm:p-8">
            <div class="flex items-start gap-4">
                <span @class(['grid size-12 shrink-0 place-items-center rounded-xl', 'bg-danger-50 text-danger-700' => $blocked, 'bg-brand-50 text-brand-700' => ! $blocked])>
                    <x-ui.icon :name="$blocked ? 'lock' : 'circle-check'" class="size-6" />
                </span>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-ink-subtle">{{ $masjid->name }}</p>
                    <h1 class="mt-1 font-display text-2xl font-medium text-brand-950">{{ __('platform.subscription.headline.'.$access->value) }}</h1>
                    <p class="mt-2 text-ink-muted">
                        @if ($access === \App\Modules\Platform\Enums\Access::Blocked)
                            {{ __('platform.subscription.text.blocked') }}
                        @elseif ($ends)
                            {{ __('platform.subscription.text.'.$access->value, ['date' => $ends->translatedFormat('d F Y')]) }}
                        @else
                            {{ __('platform.subscription.text.no_end') }}
                        @endif
                    </p>
                </div>
            </div>

            <dl class="mt-7 grid gap-4 border-t border-line pt-6 sm:grid-cols-3">
                <div>
                    <dt class="text-xs text-ink-muted">{{ __('platform.subscription.plan') }}</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $masjid->plan?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-muted">{{ __('platform.subscription.price') }}</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $masjid->plan ? money($masjid->plan->price_monthly).' / '.__('platform.month') : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-muted">{{ $masjid->status === \App\Modules\Platform\Enums\MasjidStatus::Trial ? __('platform.subscription.trial_ends') : __('platform.subscription.paid_until') }}</dt>
                    <dd class="mt-1 font-medium text-ink">{{ $ends?->translatedFormat('d M Y') ?? '—' }}</dd>
                </div>
            </dl>

            <div class="mt-7 rounded-xl bg-surface-warm p-5">
                <p class="font-medium text-ink">{{ __('platform.subscription.how_to_pay') }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ $isAdmin ? __('platform.subscription.how_to_pay_text') : __('platform.subscription.ask_admin') }}</p>
                @if ($isAdmin && ($wa || $email))
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($wa)
                            <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode(__('platform.subscription.whatsapp_text', ['name' => $masjid->name])) }}" class="rounded-full bg-brand-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-800">{{ __('landing.cta.whatsapp') }}</a>
                        @endif
                        @if ($email)
                            <a href="mailto:{{ $email }}?subject={{ rawurlencode(__('platform.subscription.email_subject', ['name' => $masjid->name])) }}" class="rounded-full border border-line-strong px-5 py-2.5 text-sm font-medium text-ink hover:bg-surface">{{ __('landing.cta.email') }}</a>
                        @endif
                    </div>
                @endif
            </div>

            @if ($isAdmin && $payments->isNotEmpty())
                <h2 class="mt-8 font-medium text-ink">{{ __('platform.subscription.payments') }}</h2>
                <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
                    @foreach ($payments as $p)
                        <li class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                            <span class="text-ink-muted">{{ $p->paid_on->translatedFormat('d M Y') }}</span>
                            <span class="text-ink-muted">{{ $p->period_start->translatedFormat('d M') }} – {{ $p->period_end->translatedFormat('d M Y') }}</span>
                            <span class="tabular font-medium text-ink">{{ money($p->amount) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
                @if (! $blocked)
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:underline"><x-ui.icon name="chevron-left" class="size-4" />{{ __('platform.subscription.back') }}</a>
                @else
                    <span></span>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-ink-muted hover:text-ink">{{ __('platform.subscription.sign_out') }}</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.public>
