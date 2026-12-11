@php
    $email = config('landing.email');
    $wa = preg_replace('/\D+/', '', (string) config('landing.whatsapp'));
    $ends = $masjid->endsOn();
    $blocked = ! $access->allowed();
    // Expired and not renewed: the records go on this day (Terms §7).
    $deletesOn = $access === \App\Modules\Platform\Enums\Access::Expired ? $masjid->deletesOn() : null;
@endphp
<x-layouts.public :title="__('platform.subscription.title')">
    <div class="mx-auto max-w-2xl">
        @if (session("paid"))
            <div class="mb-4 flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800" role="status"><x-ui.icon name="circle-check" class="size-4" />{{ __("platform.subscription.pay.success") }}</div>
        @endif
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

            @if ($deletesOn)
                <div class="mt-6 flex items-start gap-3 rounded-xl border border-danger-100 bg-danger-50 px-4 py-3 text-sm text-danger-700" role="alert">
                    <x-ui.icon name="triangle-alert" class="mt-0.5 size-4 shrink-0" />
                    <p>
                        {{ __('platform.subscription.deletion', ['days' => config('platform.data_retention_days'), 'date' => $deletesOn->translatedFormat('d F Y')]) }}
                        <a href="{{ route('legal.terms') }}#ending" class="font-medium underline underline-offset-2">{{ __('legal.terms.title') }}</a>
                    </p>
                </div>
            @endif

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

            @if ($payOnline)
                <div class="mt-7 rounded-xl border border-brand-200 bg-brand-50/50 p-5 sm:p-6" id="pay-box">
                    <p class="font-medium text-ink">{{ __('platform.subscription.pay.title') }}</p>
                    <p class="mt-1 text-sm text-ink-muted">{{ __('platform.subscription.pay.text') }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($months as $m)
                            <label class="cursor-pointer">
                                <input type="radio" name="months" value="{{ $m }}" data-total="{{ money($masjid->plan->price_monthly * $m) }}" class="peer sr-only" @checked($loop->first)>
                                <span class="block rounded-lg border border-line-strong bg-surface px-3 py-3 text-center text-sm transition peer-checked:border-brand-700 peer-checked:bg-brand-900 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                    <span class="block font-medium">{{ trans_choice('platform.subscription.pay.months', $m, ['count' => $m]) }}</span>
                                    <span class="mt-0.5 block text-xs opacity-75 tabular">{{ money($masjid->plan->price_monthly * $m) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <button type="button" id="pay-btn" class="mt-4 flex w-full items-center justify-center gap-2 rounded-full bg-brand-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-brand-800 disabled:opacity-60">
                        <x-ui.icon name="lock" class="size-4" />
                        <span>{{ __('platform.subscription.pay.button') }} <span id="pay-total" class="tabular">{{ money($masjid->plan->price_monthly * $months[0]) }}</span></span>
                    </button>
                    <p id="pay-error" class="mt-3 hidden text-sm text-danger-700" role="alert"></p>
                    <p class="mt-3 text-center text-xs text-ink-subtle">{{ __('platform.subscription.pay.secure') }}</p>
                </div>

                <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
                <script>
                    (function () {
                        const btn = document.getElementById('pay-btn'), err = document.getElementById('pay-error'), total = document.getElementById('pay-total');
                        const headers = {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content};
                        const fail = @json(__('platform.subscription.pay.failed'));
                        const show = (m) => { err.textContent = m || fail; err.classList.remove('hidden'); btn.disabled = false; };

                        document.querySelectorAll('#pay-box input[name=months]').forEach((r) => r.addEventListener('change', () => { total.textContent = r.dataset.total; }));

                        btn.addEventListener('click', async () => {
                            btn.disabled = true; err.classList.add('hidden');
                            try {
                                const months = document.querySelector('#pay-box input[name=months]:checked').value;
                                const res = await fetch(@json(route('subscription.order')), {method: 'POST', headers, body: JSON.stringify({months})});
                                const o = await res.json();
                                if (! res.ok) { return show(o.message); }

                                const rz = new Razorpay({
                                    key: o.key, amount: o.amount, currency: o.currency, name: o.name, description: o.description,
                                    order_id: o.order_id, prefill: o.prefill, theme: {color: '#053d2e'},
                                    handler: async (paid) => {
                                        const v = await fetch(@json(route('subscription.verify')), {method: 'POST', headers, body: JSON.stringify(paid)});
                                        const j = await v.json();
                                        v.ok ? (window.location.href = j.redirect) : show(j.message);
                                    },
                                    modal: {ondismiss: () => { btn.disabled = false; }},
                                });
                                rz.on('payment.failed', () => show(fail));
                                rz.open();
                            } catch (e) { show(); }
                        });
                    })();
                </script>
            @endif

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
