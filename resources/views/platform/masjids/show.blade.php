@php
    [$tone, $label] = $masjid->badge();
    $blocked = in_array($masjid->status, [\App\Modules\Platform\Enums\MasjidStatus::Suspended, \App\Modules\Platform\Enums\MasjidStatus::Cancelled], true);
    $days = $masjid->daysLeft();
@endphp
<div>
    <a href="{{ route('platform.masjids.index') }}" wire:navigate class="mb-3 inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink">
        <x-ui.icon name="chevron-left" class="size-4" />{{ __('console.masjids.title') }}
    </a>

    <x-ui.page-header :title="$masjid->name" :subtitle="collect([$masjid->city, $masjid->district, $masjid->state])->filter()->implode(', ')">
        <x-ui.button wire:click="openPayment" icon="banknote">{{ __('console.payment.record') }}</x-ui.button>
        <x-ui.button variant="secondary" wire:click="$set('trialDialog', true)" icon="clock">{{ __('console.trial.extend') }}</x-ui.button>
        <x-ui.button variant="secondary" wire:click="$set('planDialog', true)" icon="wallet">{{ __('console.plan.change') }}</x-ui.button>
        @if ($blocked)
            <x-ui.button variant="secondary" wire:click="reactivate" wire:confirm="{{ __('console.reactivate_confirm') }}" icon="circle-check">{{ __('console.reactivate') }}</x-ui.button>
        @else
            <x-ui.button variant="danger-ghost" wire:click="$set('suspendDialog', true)" icon="lock">{{ __('console.suspend.action') }}</x-ui.button>
        @endif
    </x-ui.page-header>

    @if ($temporaryPassword)
        <x-ui.alert tone="warning" :title="__('console.users.temp_title', ['user' => $temporaryFor])" class="mb-6">
            <p>{{ __('console.users.temp_text') }}</p>
            <p class="mt-2 font-mono text-base font-semibold tracking-wide text-ink">{{ $temporaryPassword }}</p>
        </x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Subscription --}}
        <x-ui.card :title="__('console.subscription')" class="lg:col-span-2">
            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-ink-muted">{{ __('console.masjids.columns.status') }}</p>
                    <p class="mt-1"><x-ui.badge :tone="$tone">{{ $label }}</x-ui.badge></p>
                    @if ($masjid->suspended_reason)
                        <p class="mt-1 text-xs text-danger-700">{{ $masjid->suspended_reason }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs text-ink-muted">{{ __('console.masjids.columns.plan') }}</p>
                    <p class="mt-1 font-medium text-ink">{{ $masjid->plan?->name ?? '—' }}</p>
                    @if ($masjid->plan)<p class="text-xs text-ink-muted">{{ money($masjid->plan->price_monthly) }} / {{ __('platform.month') }}</p>@endif
                </div>
                <div>
                    <p class="text-xs text-ink-muted">{{ $masjid->status === \App\Modules\Platform\Enums\MasjidStatus::Trial ? __('console.trial_ends') : __('console.paid_until') }}</p>
                    <p class="tabular mt-1 font-medium text-ink">{{ $masjid->endsOn()?->translatedFormat('d M Y') ?? __('console.no_end') }}</p>
                    @if ($days !== null)
                        <p @class(['text-xs', 'text-danger-700' => $days < 0, 'text-warning-700' => $days >= 0 && $days <= config('platform.remind_days'), 'text-ink-muted' => $days > config('platform.remind_days')])>
                            {{ $days >= 0 ? __('console.days_left', ['days' => $days]) : __('console.days_over', ['days' => abs($days)]) }}
                        </p>
                    @endif
                    @if ($masjid->data_deleted_at)
                        <p class="text-xs font-medium text-danger-700">{{ __('console.data_deleted', ['date' => $masjid->data_deleted_at->translatedFormat('d M Y')]) }}</p>
                    @elseif ($days !== null && $days < 0 && $masjid->deletesOn())
                        <p class="text-xs text-danger-700">{{ __('console.deletes_on', ['date' => $masjid->deletesOn()->translatedFormat('d M Y')]) }}</p>
                    @endif
                </div>
            </div>
        </x-ui.card>

        {{-- Contact --}}
        <x-ui.card :title="__('console.contact')">
            <dl class="space-y-2.5 text-sm">
                <div><dt class="text-xs text-ink-muted">{{ __('console.masjids.columns.contact') }}</dt><dd class="text-ink">{{ $masjid->contact_name }}</dd></div>
                <div><dt class="text-xs text-ink-muted">{{ __('console.terms_accepted') }}</dt><dd class="text-ink">{{ $masjid->terms_accepted_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-ink-muted">{{ __('common.labels.phone') }}</dt><dd><a href="tel:{{ $masjid->contact_phone }}" class="text-brand-700 hover:underline">{{ $masjid->contact_phone }}</a></dd></div>
                @if ($masjid->contact_email)
                    <div><dt class="text-xs text-ink-muted">{{ __('console.email') }}</dt><dd><a href="mailto:{{ $masjid->contact_email }}" class="text-brand-700 hover:underline">{{ $masjid->contact_email }}</a></dd></div>
                @endif
                @if ($masjid->address)
                    <div><dt class="text-xs text-ink-muted">{{ __('console.address') }}</dt><dd class="text-ink">{{ $masjid->address }}</dd></div>
                @endif
                <div><dt class="text-xs text-ink-muted">{{ __('console.masjids.columns.registered') }}</dt><dd class="text-ink">{{ $masjid->created_at->translatedFormat('d M Y') }}</dd></div>
            </dl>
        </x-ui.card>
    </div>

    {{-- Usage --}}
    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-6">
        @foreach (['users' => 'users', 'households' => 'house', 'residents' => 'user', 'students' => 'graduation-cap', 'teachers' => 'contact', 'transactions' => 'banknote'] as $key => $icon)
            <x-ui.stat :label="__('console.usage.'.$key)" :value="num($usage[$key])" :icon="$icon" tone="neutral" />
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Administrators and teachers --}}
        <x-ui.card :title="__('console.users.title')" :padded="false">
            @forelse ($users as $user)
                <div class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 first:border-t-0">
                    <div class="min-w-0">
                        <p class="truncate font-medium text-ink">{{ $user->name }} <span class="text-xs font-normal text-ink-muted">@ {{ $user->username }}</span></p>
                        <p class="text-xs text-ink-muted">
                            {{ $user->primaryRole()?->label() ?? '—' }} ·
                            {{ $user->last_login_at ? __('console.users.last_login', ['when' => $user->last_login_at->diffForHumans()]) : __('console.users.never') }}
                            @unless ($user->is_active) · <span class="text-danger-700">{{ __('common.labels.inactive') }}</span> @endunless
                        </p>
                    </div>
                    <x-ui.button size="sm" variant="ghost" icon="key-round" wire:click="resetPassword({{ $user->id }})"
                                 wire:confirm="{{ __('console.users.reset_confirm', ['user' => $user->username]) }}">{{ __('console.users.reset') }}</x-ui.button>
                </div>
            @empty
                <x-ui.empty-state icon="users" :title="__('console.users.empty')" compact />
            @endforelse
        </x-ui.card>

        {{-- Notes --}}
        <x-ui.card :title="__('console.notes')" :description="__('console.notes_hint')">
            <form wire:submit="saveNotes" class="space-y-3">
                <x-form.textarea name="notes" wire:model="notes" rows="6" />
                <div class="flex justify-end"><x-ui.button type="submit" size="sm" variant="secondary" loading="saveNotes">{{ __('common.actions.save') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>

    {{-- Payments --}}
    <x-ui.card :title="__('console.payment.history')" :padded="false" class="mt-6">
        <x-ui.table>
            <x-slot:head>
                <x-ui.th>{{ __('console.payment.fields.paid_on') }}</x-ui.th>
                <x-ui.th align="right">{{ __('console.payment.fields.amount') }}</x-ui.th>
                <x-ui.th>{{ __('console.payment.period') }}</x-ui.th>
                <x-ui.th class="hidden md:table-cell">{{ __('console.payment.fields.method') }}</x-ui.th>
                <x-ui.th class="hidden lg:table-cell">{{ __('console.payment.fields.reference') }}</x-ui.th>
                <x-ui.th class="hidden lg:table-cell">{{ __('console.payment.by') }}</x-ui.th>
            </x-slot:head>
            @forelse ($payments as $p)
                <tr>
                    <x-ui.td class="tabular">{{ $p->paid_on->translatedFormat('d M Y') }}</x-ui.td>
                    <x-ui.td align="right" class="tabular font-medium">{{ money($p->amount) }}</x-ui.td>
                    <x-ui.td class="tabular">{{ $p->period_start->translatedFormat('d M Y') }} – {{ $p->period_end->translatedFormat('d M Y') }} <span class="text-xs text-ink-muted">({{ trans_choice('console.payment.months', $p->months, ['count' => $p->months]) }})</span></x-ui.td>
                    <x-ui.td class="hidden md:table-cell">{{ __('console.payment.methods.'.$p->method) }}</x-ui.td>
                    <x-ui.td class="hidden lg:table-cell text-ink-muted">{{ $p->reference ?? '—' }}</x-ui.td>
                    <x-ui.td class="hidden lg:table-cell text-ink-muted">{{ $p->recorder?->name ?? '—' }}</x-ui.td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="banknote" :title="__('console.payment.empty')" compact /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>

    {{-- Record payment --}}
    <x-ui.modal wire:model="paymentDialog" :title="__('console.payment.record')">
        <form wire:submit="recordPayment" id="payment-form" class="grid gap-4 sm:grid-cols-2" novalidate>
            <x-form.field :label="__('console.payment.fields.months')" for="payment.months" required>
                <x-form.select name="payment.months" wire:model.live="payment.months" :options="collect([1, 3, 6, 12, 24])->mapWithKeys(fn ($n) => [$n => trans_choice('console.payment.months', $n, ['count' => $n])])->all()" />
            </x-form.field>
            <x-form.field :label="__('console.payment.fields.amount')" for="payment.amount" required>
                <x-form.input name="payment.amount" type="number" step="1" min="0" wire:model="payment.amount" />
            </x-form.field>
            <x-form.field :label="__('console.payment.fields.method')" for="payment.method" required>
                <x-form.select name="payment.method" wire:model="payment.method" :options="collect(\App\Modules\Platform\Models\SubscriptionPayment::METHODS)->mapWithKeys(fn ($m) => [$m => __('console.payment.methods.'.$m)])->all()" />
            </x-form.field>
            <x-form.field :label="__('console.payment.fields.paid_on')" for="payment.paid_on" required>
                <x-form.input name="payment.paid_on" type="date" wire:model="payment.paid_on" max="{{ now()->toDateString() }}" />
            </x-form.field>
            <x-form.field :label="__('console.payment.fields.reference')" for="payment.reference" class="sm:col-span-2" :hint="__('console.payment.reference_hint')">
                <x-form.input name="payment.reference" wire:model="payment.reference" />
            </x-form.field>
            <x-form.field :label="__('console.payment.fields.notes')" for="payment.notes" class="sm:col-span-2">
                <x-form.input name="payment.notes" wire:model="payment.notes" />
            </x-form.field>
            <p class="text-xs text-ink-muted sm:col-span-2">{{ __('console.payment.extends_hint') }}</p>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="payment-form" loading="recordPayment">{{ __('console.payment.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Extend trial --}}
    <x-ui.modal wire:model="trialDialog" :title="__('console.trial.extend')" max-width="sm">
        <form wire:submit="extendTrial" id="trial-form" novalidate>
            <x-form.field :label="__('console.trial.days')" for="trialDays" required>
                <x-form.input name="trialDays" type="number" min="1" max="90" wire:model="trialDays" />
            </x-form.field>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="trial-form" loading="extendTrial">{{ __('console.trial.extend') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Change plan --}}
    <x-ui.modal wire:model="planDialog" :title="__('console.plan.change')" max-width="sm">
        <form wire:submit="changePlan" id="plan-change-form" novalidate>
            <x-form.field :label="__('console.masjids.columns.plan')" for="planId" required>
                <x-form.select name="planId" wire:model="planId" :options="$plans->mapWithKeys(fn ($p) => [$p->id => $p->name.' · '.money($p->price_monthly)])->all()" />
            </x-form.field>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="plan-change-form" loading="changePlan">{{ __('common.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Suspend --}}
    <x-ui.modal wire:model="suspendDialog" :title="__('console.suspend.action')" max-width="sm">
        <form wire:submit="suspend" id="suspend-form" class="space-y-3" novalidate>
            <p class="text-sm text-ink-muted">{{ __('console.suspend.text') }}</p>
            <x-form.field :label="__('console.suspend.reason')" for="suspendReason" required>
                <x-form.textarea name="suspendReason" wire:model="suspendReason" rows="3" />
            </x-form.field>
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="open = false">{{ __('common.actions.cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="suspend-form" variant="danger" loading="suspend">{{ __('console.suspend.action') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
