<?php

namespace App\Support;

/** Opens WhatsApp with a message ready to send, for when email is not available. */
class WhatsApp
{
    public static function url(?string $phone, string $text): string
    {
        $digits = ltrim(preg_replace('/\D/', '', (string) $phone), '0');

        if (strlen($digits) === 10) {
            $digits = '91'.$digits; // Indian number without the country code
        }

        // Without a number WhatsApp asks who to send it to.
        return "https://wa.me/{$digits}?text=".rawurlencode($text);
    }
}
