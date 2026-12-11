<x-mail::message>
{{ __('mail.greeting', ['name' => $recipientName]) }}

{{ __('mail.reminder.'.$kind.'.intro', $facts) }}

{{ __('mail.reminder.'.$kind.'.detail', $facts) }}

<x-mail::button :url="route('subscription')">
{{ __('mail.reminder.action') }}
</x-mail::button>

@if (config('legal.email') || config('legal.whatsapp'))
{{ __('mail.reminder.help', ['email' => config('legal.email'), 'phone' => config('legal.whatsapp') ? '+'.preg_replace('/\D+/', '', (string) config('legal.whatsapp')) : '']) }}
@endif

{{ __('mail.salutation', ['name' => config('landing.name')]) }}
</x-mail::message>
