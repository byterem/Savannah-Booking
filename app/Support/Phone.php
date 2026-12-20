<?php

namespace App\Support;

class Phone
{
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
