<?php

namespace App\Support;

class Phone
{
    /**
     * Convert a Kenyan mobile number (07.., 01.., +254.., 254..) to the +254... format SMS needs.
     * Returns null for any number that is not a Kenyan mobile number.
     */
    public static function sms(?string $phone): ?string
    {
        $compact = preg_replace('/[\s\-\(\)\.]+/', '', (string) $phone) ?? '';

        if (preg_match('/^\+254[17]\d{8}$/', $compact)) {
            return $compact;
        }

        if (preg_match('/^254[17]\d{8}$/', $compact)) {
            return '+'.$compact;
        }

        if (preg_match('/^0[17]\d{8}$/', $compact)) {
            return '+254'.substr($compact, 1);
        }

        return null;
    }

    /** Convert a Kenyan number (07.., 01.., +254.., 254..) to the 254.. format WhatsApp needs. */
    public static function whatsapp(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($digits, '254')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '254'.substr($digits, 1);
        }

        return $digits;
    }
}
