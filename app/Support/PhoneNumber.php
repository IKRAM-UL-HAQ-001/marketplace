<?php

namespace App\Support;

/**
 * Azerbaijan phone numbers. Everything is stored as +994XXXXXXXXX so that
 * "050 123 45 67", "0501234567", "+994 50 123 45 67" are the same number.
 */
final class PhoneNumber
{
    /** @return string|null  E.164 (+994...) or null when it is not a valid AZ number */
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $input);
        $country = config('marketplace.phone_country_code', '994');

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, $country)) {
            $national = substr($digits, strlen($country));
        } elseif (str_starts_with($digits, '0')) {
            $national = substr($digits, 1);
        } else {
            $national = $digits;
        }

        // 9 digits: 2-digit operator/city code + 7-digit subscriber number.
        if (! preg_match('/^[1-9][0-9]{8}$/', $national)) {
            return null;
        }

        return '+'.$country.$national;
    }

    public static function looksLikePhone(string $input): bool
    {
        return preg_match('/^[+\d][\d\s().-]{6,}$/', trim($input)) === 1;
    }

    /** +994501234567 -> +994 50 123 45 67 */
    public static function format(?string $e164): string
    {
        if (! $e164 || ! preg_match('/^\+994(\d{2})(\d{3})(\d{2})(\d{2})$/', $e164, $m)) {
            return (string) $e164;
        }

        return "+994 {$m[1]} {$m[2]} {$m[3]} {$m[4]}";
    }

    /** wa.me wants digits only, with country code. */
    public static function whatsappDigits(?string $e164): string
    {
        return preg_replace('/\D+/', '', (string) $e164);
    }
}
