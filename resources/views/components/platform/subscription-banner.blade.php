{{-- Reminder at the top of every page when the trial or paid period is about to end. --}}
@php
    $tenancy = app(\App\Core\Tenancy\Tenancy::class);
    $masjid = $tenancy->masjid();
    $access = $masjid?->access();
    $days = $masjid?->daysLeft();
    $show = $masjid && auth()->user()?->isAdmin()
        && ($access === \App\Modules\Platform\Enums\Access::Grace || ($days !== null && $days >= 0 && $days <= config('platform.remind_days')));
@endphp
@if ($show)
    <div @class(['no-print mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border px-4 py-3 text-sm',
        'border-warning-100 bg-warning-50 text-warning-700' => $access === \App\Modules\Platform\Enums\Access::Grace || $days <= 3,
        'border-gold-200 bg-gold-50 text-gold-700' => $access !== \App\Modules\Platform\Enums\Access::Grace && $days > 3])>
        <span class="flex items-center gap-2">
            <x-ui.icon name="clock" class="size-4 shrink-0" />
            @if ($access === \App\Modules\Platform\Enums\Access::Grace)
                {{ __('platform.banner.grace', ['date' => $masjid->endsOn()->addDays((int) config('platform.grace_days'))->translatedFormat('d M')]) }}
            @elseif ($masjid->status === \App\Modules\Platform\Enums\MasjidStatus::Trial)
                {{ trans_choice('platform.banner.trial', $days, ['count' => $days]) }}
            @else
                {{ trans_choice('platform.banner.renew', $days, ['count' => $days]) }}
            @endif
        </span>
        <a href="{{ route('subscription') }}" class="font-medium underline underline-offset-2">{{ __('platform.banner.action') }}</a>
    </div>
@endif
