<div class="grid gap-10 lg:grid-cols-[1fr_1.35fr] lg:gap-14">
    {{-- Why sign up --}}
    <aside class="lg:pt-6">
        <p class="inline-flex items-center gap-2 rounded-full border border-gold-200 bg-gold-50 px-3.5 py-1 text-xs font-medium text-gold-700">
            <span class="size-1.5 rounded-full bg-gold-500"></span>{{ __('platform.register.eyebrow', ['days' => $trialDays]) }}
        </p>
        <h1 class="mt-5 font-display text-4xl font-medium leading-tight tracking-tight text-brand-950">{{ __('platform.register.title') }}</h1>
        <p class="mt-4 text-ink-muted">{{ __('platform.register.subtitle', ['days' => $trialDays]) }}</p>

        <ul class="mt-8 space-y-4">
            @foreach (__('platform.register.points') as $point)
                <li class="flex items-start gap-3 text-sm text-ink">
                    <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-brand-900 text-gold-500"><x-ui.icon name="check" class="size-3" /></span>
                    {{ $point }}
                </li>
            @endforeach
        </ul>

        @if ($plans->isNotEmpty())
            <div class="mt-8 rounded-2xl border border-line bg-surface p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-subtle">{{ __('platform.register.after_trial') }}</p>
                @foreach ($plans as $plan)
                    <div class="mt-3 flex items-baseline justify-between gap-4">
                        <span class="font-medium text-ink">{{ $plan->name }}</span>
                        <span class="font-display text-xl text-brand-900">{{ money($plan->price_monthly) }}<span class="text-sm text-ink-muted"> / {{ __('platform.month') }}</span></span>
                    </div>
                    @if ($plan->description)
                        <p class="text-xs text-ink-muted">{{ $plan->description }}</p>
                    @endif
                @endforeach
            </div>
        @endif
    </aside>

    {{-- The form --}}
    <form wire:submit="register" class="rounded-2xl border border-line bg-surface p-6 shadow-[0_30px_80px_-40px_rgb(5_61_46/0.35)] sm:p-8" novalidate>
        <div aria-hidden="true" class="absolute -left-[9999px]">
            <label for="website">Website</label>
            <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
        </div>

        <h2 class="font-display text-xl font-medium text-brand-950">{{ __('platform.register.masjid_section') }}</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-form.field :label="__('platform.register.attributes.masjid_name')" for="masjid_name" required class="sm:col-span-2">
                <x-form.input name="masjid_name" wire:model="masjid_name" autofocus :placeholder="__('platform.register.placeholders.masjid_name')" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.city')" for="city" required>
                <x-form.input name="city" wire:model="city" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.district')" for="district">
                <x-form.input name="district" wire:model="district" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.state')" for="state">
                <x-form.input name="state" wire:model="state" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.address')" for="address">
                <x-form.input name="address" wire:model="address" />
            </x-form.field>
        </div>

        <h2 class="mt-8 font-display text-xl font-medium text-brand-950">{{ __('platform.register.admin_section') }}</h2>
        <p class="mt-1 text-sm text-ink-muted">{{ __('platform.register.admin_hint') }}</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-form.field :label="__('platform.register.attributes.contact_name')" for="contact_name" required>
                <x-form.input name="contact_name" wire:model="contact_name" autocomplete="name" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.phone')" for="phone" required>
                <x-form.input name="phone" type="tel" wire:model="phone" autocomplete="tel" inputmode="tel" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.email')" for="email">
                <x-form.input name="email" type="email" wire:model="email" autocomplete="email" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.username')" for="username" required :hint="__('platform.register.username_hint')">
                <x-form.input name="username" wire:model="username" autocomplete="username" autocapitalize="none" spellcheck="false" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.password')" for="password" required :hint="__('platform.register.password_hint')">
                <x-form.password name="password" wire:model="password" autocomplete="new-password" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.password_confirmation')" for="password_confirmation" required>
                <x-form.password name="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" />
            </x-form.field>
            <x-form.field :label="__('platform.register.attributes.locale')" for="locale" required>
                <x-form.select name="locale" wire:model="locale" :options="config('app.supported_locales')" />
            </x-form.field>
            @if ($plans->count() > 1)
                <x-form.field :label="__('platform.register.attributes.plan_id')" for="plan_id">
                    <x-form.select name="plan_id" wire:model="plan_id" :options="$plans->mapWithKeys(fn ($p) => [$p->id => $p->name.' · '.money($p->price_monthly).' / '.__('platform.month')])->all()" />
                </x-form.field>
            @endif
        </div>

        <div class="mt-6">
            <x-form.checkbox name="terms" wire:model="terms" :label="__('platform.register.terms')" />
            @error('terms') <p class="mt-1 text-xs text-danger-700">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled"
                class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-full bg-brand-900 px-6 py-3.5 text-sm font-medium text-white shadow-pop transition hover:bg-brand-800 disabled:opacity-60">
            <span wire:loading.remove wire:target="register">{{ __('platform.register.submit', ['days' => $trialDays]) }}</span>
            <span wire:loading wire:target="register">{{ __('platform.register.creating') }}</span>
            <x-ui.icon name="arrow-right" class="size-4" wire:loading.remove wire:target="register" />
        </button>

        <p class="mt-4 text-center text-sm text-ink-muted">
            {{ __('platform.register.have_account') }} <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:underline">{{ __('landing.nav.sign_in') }}</a>
        </p>
    </form>
</div>
