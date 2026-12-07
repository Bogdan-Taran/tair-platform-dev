<?php

namespace App\Support;

class PhoneNumber
{
    public static function normalize(?string $value): string
    {
        $digits = preg_replace('/\D/', '', $value ?? '');
        if (strlen($digits) === 11 && $digits[0] === '8' && ! str_starts_with(trim($value), '+')) {
            $digits = '7'.substr($digits, 1);
        }

        return $digits === '' ? '' : '+'.$digits;
    }
}
