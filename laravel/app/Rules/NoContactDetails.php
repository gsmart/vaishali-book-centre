<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Requests to designers go through VBC, so public texts may not contain a phone number, email or web address. */
class NoContactDetails implements ValidationRule
{
    private const PATTERNS = [
        '/[^\s@]+@[^\s@]+\.\w+/u',                      // email
        '/(?<!\d)[6-9](?:[ .-]?\d){9}(?!\d)/',          // Indian mobile number
        '~https?://|www\.|\b[\w-]+\.(?:com|in|net|org|co|shop|store|me|art|design|studio)\b~i', // web address
        '/(?<![\w@])@\w{3,}/u',                         // @handle
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (self::PATTERNS as $pattern) {
            if (is_string($value) && preg_match($pattern, $value)) {
                $fail('Please leave out phone numbers, emails, web addresses and @names. Customers reach you through VBC.');

                return;
            }
        }
    }
}
