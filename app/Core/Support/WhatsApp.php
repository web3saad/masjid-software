<?php

namespace App\Core\Support;

/**
 * Click-to-chat links (wa.me). Nothing is sent by the server: the link opens WhatsApp on the
 * user's own phone or computer with the message ready, and they press send.
 */
final class WhatsApp
{
    /** International number without "+" (e.g. 919876543210), or null when the number is not usable. */
    public static function number(?string $mobile): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile);

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            $digits = config('app.phone_country_code', '91').$digits;
        }

        return strlen($digits) >= 11 && strlen($digits) <= 15 ? $digits : null;
    }

    /** Chat with one person, message pre-filled. */
    public static function to(?string $mobile, string $text): ?string
    {
        $number = self::number($mobile);

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($text) : null;
    }

    /** Pick any chat or group to share the message with. */
    public static function share(string $text): string
    {
        return 'https://wa.me/?text='.rawurlencode($text);
    }
}
