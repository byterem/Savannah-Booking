<?php

namespace App\Sms;

use App\Models\Booking;
use Illuminate\Support\Str;

final class SmsMessage
{
    public const LIMIT = 160;

    /** Booking SMS sent right after the booking, with the cancel link. */
    public static function booking(Booking $booking, string $link): string
    {
        $bookingStatus = $booking->status === 'pending' ? 'Pending.' : 'Confirmed.';

        return self::build(
            $booking,
            fn (array $p, string $name, string $restaurant): string => self::hi($name).$restaurant.': '
                .$p['date'].' '.$p['time'].', '.$p['party'].' guests. '.$bookingStatus
                .' Cancel: '.$link,
        );
    }

    /** Staff status SMS: confirmed, declined or cancelled. */
    public static function status(Booking $booking, string $label): string
    {
        $line = match ($label) {
            'confirmed' => 'Your booking is confirmed.',
            'declined' => 'Your booking was declined. Please call us to change it.',
            'cancelled' => 'Your booking was cancelled.',
            default => 'Your booking status changed.',
        };

        return self::build(
            $booking,
            fn (array $p, string $name, string $restaurant): string => self::hi($name).$restaurant.': '
                .$p['date'].' at '.$p['time'].', '.$p['party'].' guests. '.$line,
        );
    }

    /** Reminder SMS about 24 hours before, with the booking link. */
    public static function reminder(Booking $booking, string $link): string
    {
        return self::build(
            $booking,
            fn (array $p, string $name, string $restaurant): string => self::hi($name).'Reminder: '
                .$restaurant.', '.$p['date'].' at '.$p['time'].', '.$p['party']
                .' guests. Cancel: '.$link,
        );
    }

    /**
     * Keep only basic GSM characters, with no emoji, curly quotes or special dashes.
     */
    public static function clean(?string $value): string
    {
        $text = strtr((string) $value, [
            "\u{2018}" => "'", "\u{2019}" => "'", "\u{201A}" => "'", "\u{201B}" => "'",
            "\u{201C}" => '"', "\u{201D}" => '"', "\u{201E}" => '"',
            "\u{2013}" => '-', "\u{2014}" => '-', "\u{2010}" => '-', "\u{2011}" => '-', "\u{2212}" => '-',
            "\u{2026}" => '...', "\u{2022}" => '-', "\u{00B7}" => '-', "\u{00A0}" => ' ',
        ]);

        $text = Str::ascii($text);
        $text = preg_replace('/[^A-Za-z0-9 \r\n@£¥¤_!"#%&\'()*+,\-.\/:;<=>?]/', '', $text) ?? '';
        $text = preg_replace('/\s+/', ' ', $text) ?? '';

        return trim($text);
    }

    private static function build(Booking $booking, callable $template): string
    {
        $starts = $booking->starts_at->copy()->timezone(config('app.timezone', 'Africa/Nairobi'));

        $parts = [
            'name' => self::clean($booking->name),
            'restaurant' => self::clean($booking->restaurant?->name ?? 'Savannah Grill') ?: 'Restaurant',
            'date' => $starts->format('j M Y'),
            'time' => $starts->format('H:i'),
            'party' => (string) $booking->party_size,
        ];

        $restaurant = self::truncate($parts['restaurant'], 80);

        // Keep the guest name if it fits, then shorten it before dropping it.
        foreach ([24, 16, 8, 0] as $nameLength) {
            $name = $nameLength > 0 ? self::truncate($parts['name'], $nameLength) : '';
            $text = self::clean($template($parts, $name, $restaurant));
            if (strlen($text) <= self::LIMIT) {
                return $text;
            }
        }

        // Then shorten the restaurant name until the message fits in 160 characters.
        $max = min(80, strlen($parts['restaurant']));
        for ($length = $max - 1; $length >= 1; $length--) {
            $short = self::truncate($parts['restaurant'], $length);
            $text = self::clean($template($parts, '', $short));
            if (strlen($text) <= self::LIMIT) {
                return $text;
            }
        }

        return self::truncate(self::clean($template($parts, '', $parts['restaurant'])), self::LIMIT);
    }

    private static function hi(string $name): string
    {
        return $name === '' ? '' : 'Hi '.$name.'. ';
    }

    private static function truncate(string $value, int $max): string
    {
        if ($max <= 0) {
            return '';
        }

        if (mb_strlen($value) <= $max) {
            return $value;
        }

        if ($max <= 3) {
            return mb_substr($value, 0, $max);
        }

        return rtrim(mb_substr($value, 0, $max - 3)).'...';
    }
}
