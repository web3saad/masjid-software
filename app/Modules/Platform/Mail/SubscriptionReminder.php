<?php

namespace App\Modules\Platform\Mail;

use App\Modules\Platform\Models\Masjid;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "Your trial / plan is ending (or ended, or your records will be deleted)" for one masjid. */
class SubscriptionReminder extends Mailable
{
    public function __construct(
        public readonly Masjid $masjid,
        public readonly string $kind,
        public readonly string $recipientName,
    ) {}

    /** @return array<string, string> the :placeholders used in the mail texts */
    public function facts(): array
    {
        $date = fn (?\DateTimeInterface $d) => $d ? \Carbon\CarbonImmutable::instance($d)->translatedFormat('d F Y') : '';

        return [
            'masjid' => $this->masjid->name,
            'date' => $date($this->masjid->endsOn()),
            'delete_date' => $date($this->masjid->deletesOn()),
            'price' => $this->masjid->plan ? money($this->masjid->plan->price_monthly) : '',
            'grace' => (string) config('platform.grace_days'),
            'retention' => (string) config('platform.data_retention_days'),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.reminder.'.$this->kind.'.subject', $this->facts()));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reminder', with: ['facts' => $this->facts()]);
    }
}
