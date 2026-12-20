<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class OpeningHour extends Model
{
    use BelongsToRestaurant;

    public const DAYS = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    protected $fillable = ['restaurant_id', 'day_of_week', 'opens', 'closes', 'is_closed'];

    protected $casts = [
        'is_closed' => 'boolean',
    ];

    public static function label(int $day): string
    {
        return self::DAYS[$day] ?? '';
    }

    public function isOpen(): bool
    {
        return ! $this->is_closed && $this->opens && $this->closes;
    }

    /** One line for the booking page, e.g. "Open Tuesday to Sunday, 11:00 to 22:00". */
    public static function summary(): string
    {
        return static::formatSummary(static::all());
    }

    public static function formatSummary(Collection $rows): string
    {
        $hours = $rows->keyBy('day_of_week');
        $order = [1, 2, 3, 4, 5, 6, 0]; // Monday first
        $groups = [];

        foreach ($order as $pos => $day) {
            $row = $hours[$day] ?? null;
            if (! $row || ! $row->isOpen()) {
                continue;
            }

            $time = $row->opens.' to '.$row->closes;
            $last = count($groups) - 1;

            if ($last >= 0 && $groups[$last]['time'] === $time && $groups[$last]['end'] === $pos - 1) {
                $groups[$last]['end'] = $pos;
                $groups[$last]['days'][] = $day;
            } else {
                $groups[] = ['time' => $time, 'start' => $pos, 'end' => $pos, 'days' => [$day]];
            }
        }

        if ($groups === []) {
            return 'Closed until further notice';
        }

        $parts = array_map(function (array $group) {
            $names = array_map(fn (int $day) => self::label($day), $group['days']);
            if (count($names) === 1) {
                $days = $names[0];
            } elseif (count($names) === 2) {
                $days = $names[0].' and '.$names[1];
            } else {
                $days = $names[0].' to '.end($names);
            }

            return $days.', '.$group['time'];
        }, $groups);

        return 'Open '.implode('; ', $parts);
    }
}
