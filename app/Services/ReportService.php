<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const TIMEZONE = 'Africa/Nairobi';

    /** @var array<int, string> */
    public const WEEKDAYS = [
        1 => 'Mon',
        2 => 'Tue',
        3 => 'Wed',
        4 => 'Thu',
        5 => 'Fri',
        6 => 'Sat',
        7 => 'Sun',
    ];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'seated' => 'Seated',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'no_show' => 'No-show',
    ];

    /**
     * Build the full report data for the given Nairobi-time date range (inclusive).
     * Queries only unencrypted columns.
     *
     * @return array<string, mixed>
     */
    public function build(Carbon $from, Carbon $to, ?int $restaurantId = null): array
    {
        $start = $from->copy()->timezone(self::TIMEZONE)->startOfDay();
        $end = $to->copy()->timezone(self::TIMEZONE)->endOfDay();

        $days = (int) $start->diffInDays($end->copy()->startOfDay()) + 1;
        $prevStart = $start->copy()->subDays($days)->startOfDay();
        $prevEnd = $start->copy()->subDay()->endOfDay();

        $currentRows = $this->fetchRows($start, $end, $restaurantId);
        $previousRows = $this->fetchRows($prevStart, $prevEnd, $restaurantId);

        $current = $this->summarize($currentRows);
        $previous = $this->summarize($previousRows);

        $changes = [
            'total_bookings' => $this->percentChange($current['total_bookings'], $previous['total_bookings']),
            'total_guests' => $this->percentChange($current['total_guests'], $previous['total_guests']),
            'avg_party_size' => $this->percentChange($current['avg_party_size'], $previous['avg_party_size']),
            'no_show_rate' => $this->percentChange($current['no_show_rate'], $previous['no_show_rate']),
            'cancellation_rate' => $this->percentChange($current['cancellation_rate'], $previous['cancellation_rate']),
            'online_share' => $this->percentChange($current['online_share'], $previous['online_share']),
            'deposits_paid' => $this->percentChange($current['deposits_paid'], $previous['deposits_paid']),
            'avg_days_ahead' => $this->percentChange($current['avg_days_ahead'], $previous['avg_days_ahead']),
        ];

        $perDay = $this->buildPerDay($currentRows, $start, $days);
        $byWeekday = $this->buildByWeekday($currentRows);
        $hours = $this->resolveHours($currentRows);
        $byHour = $this->buildByHour($currentRows, $hours);
        $statusSplit = $this->buildStatusSplit($currentRows);
        $heatmap = $this->buildHeatmap($currentRows, $hours);
        $smsPerDay = $this->buildSmsPerDay($start, $end, $restaurantId, $days);
        $smsTotal = array_sum(array_column($smsPerDay, 'count'));

        return [
            'from' => $start,
            'to' => $end,
            'days' => $days,
            'prev_from' => $prevStart,
            'prev_to' => $prevEnd,
            'current' => $current,
            'previous' => $previous,
            'changes' => $changes,
            'per_day' => $perDay,
            'by_weekday' => $byWeekday,
            'by_hour' => $byHour,
            'status_split' => $statusSplit,
            'heatmap' => $heatmap,
            'hours' => $hours,
            'sms_per_day' => $smsPerDay,
            'sms_total' => $smsTotal,
            'has_data' => $current['total_bookings'] > 0,
        ];
    }

    /**
     * Count SMS sent successfully per day, scoped to the restaurant.
     *
     * @return array<int, array{date: string, label: string, count: int}>
     */
    private function buildSmsPerDay(Carbon $start, Carbon $end, ?int $restaurantId, int $days): array
    {
        $query = DB::table('sms_logs as s')
            ->join('bookings as b', 'b.id', '=', 's.booking_id')
            ->where('s.status', 'sent')
            ->whereBetween('s.created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->select(['s.created_at']);

        if ($restaurantId !== null) {
            $query->where('b.restaurant_id', $restaurantId);
        }

        $counts = $query->get()->countBy(function ($row) {
            return Carbon::parse($row->created_at)->timezone(self::TIMEZONE)->toDateString();
        });

        $result = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $result[] = [
                'date' => $key,
                'label' => $day->format('j M'),
                'count' => (int) ($counts[$key] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * Protect a CSV cell value from spreadsheet formula injection.
     */
    public static function sanitizeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * Fetch only unencrypted columns for the given Nairobi-time window.
     */
    private function fetchRows(Carbon $start, Carbon $end, ?int $restaurantId = null): Collection
    {
        $query = DB::table('bookings')
            ->select([
                'starts_at',
                'created_at',
                'party_size',
                'status',
                'source',
                'deposit_required',
                'deposit_paid',
            ])
            ->whereBetween('starts_at', [$start->toDateTimeString(), $end->toDateTimeString()]);

        if ($restaurantId !== null) {
            $query->where('restaurant_id', $restaurantId);
        }

        return $query->get()
            ->map(function ($row) {
                $startsAt = Carbon::parse($row->starts_at, self::TIMEZONE);
                $createdAt = Carbon::parse($row->created_at, self::TIMEZONE);

                return (object) [
                    'starts_at' => $startsAt,
                    'created_at' => $createdAt,
                    'party_size' => (int) $row->party_size,
                    'status' => (string) $row->status,
                    'source' => (string) $row->source,
                    'deposit_required' => (bool) $row->deposit_required,
                    'deposit_paid' => (bool) $row->deposit_paid,
                ];
            });
    }

    /**
     * @return array<string, int|float>
     */
    private function summarize(Collection $rows): array
    {
        $total = $rows->count();
        $guests = $rows->sum('party_size');
        $noShows = $rows->where('status', 'no_show')->count();
        $cancelled = $rows->where('status', 'cancelled')->count();
        $online = $rows->where('source', 'online')->count();
        $staff = $rows->where('source', 'staff')->count();
        $depositsDue = $rows->where('deposit_required', true)->count();
        $depositsPaid = $rows->where('deposit_required', true)->where('deposit_paid', true)->count();

        $daysAheadTotal = $rows->sum(function ($row) {
            return max(0, $row->created_at->diffInHours($row->starts_at, false) / 24);
        });

        return [
            'total_bookings' => $total,
            'total_guests' => $guests,
            'avg_party_size' => $total > 0 ? round($guests / $total, 1) : 0.0,
            'no_show_count' => $noShows,
            'no_show_rate' => $total > 0 ? round(($noShows / $total) * 100, 1) : 0.0,
            'cancelled_count' => $cancelled,
            'cancellation_rate' => $total > 0 ? round(($cancelled / $total) * 100, 1) : 0.0,
            'online_count' => $online,
            'staff_count' => $staff,
            'online_share' => $total > 0 ? round(($online / $total) * 100, 1) : 0.0,
            'staff_share' => $total > 0 ? round(($staff / $total) * 100, 1) : 0.0,
            'deposits_due' => $depositsDue,
            'deposits_paid' => $depositsPaid,
            'avg_days_ahead' => $total > 0 ? round($daysAheadTotal / $total, 1) : 0.0,
        ];
    }

    private function percentChange(int|float $current, int|float $previous): ?float
    {
        if ((float) $previous === 0.0) {
            return (float) $current === 0.0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * @return array<int, array{date: string, label: string, count: int}>
     */
    private function buildPerDay(Collection $rows, Carbon $start, int $days): array
    {
        $counts = $rows->countBy(fn ($row) => $row->starts_at->toDateString());
        $result = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $result[] = [
                'date' => $key,
                'label' => $day->format('j M'),
                'count' => (int) ($counts[$key] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * @return array<int, array{weekday: int, label: string, count: int}>
     */
    private function buildByWeekday(Collection $rows): array
    {
        $counts = $rows->countBy(fn ($row) => $row->starts_at->dayOfWeekIso);
        $result = [];

        foreach (self::WEEKDAYS as $iso => $label) {
            $result[] = [
                'weekday' => $iso,
                'label' => $label,
                'count' => (int) ($counts[$iso] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * @return array<int, int>
     */
    private function resolveHours(Collection $rows): array
    {
        $min = 11;
        $max = 22;

        if ($rows->isNotEmpty()) {
            $min = min($min, (int) $rows->min(fn ($row) => $row->starts_at->hour));
            $max = max($max, (int) $rows->max(fn ($row) => $row->starts_at->hour));
        }

        return range($min, $max);
    }

    /**
     * @param  array<int, int>  $hours
     * @return array<int, array{hour: int, label: string, count: int}>
     */
    private function buildByHour(Collection $rows, array $hours): array
    {
        $counts = $rows->countBy(fn ($row) => $row->starts_at->hour);
        $result = [];

        foreach ($hours as $hour) {
            $result[] = [
                'hour' => $hour,
                'label' => sprintf('%02d:00', $hour),
                'count' => (int) ($counts[$hour] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * @return array<int, array{status: string, label: string, count: int, share: float}>
     */
    private function buildStatusSplit(Collection $rows): array
    {
        $total = $rows->count();
        $counts = $rows->countBy('status');
        $result = [];

        foreach (self::STATUS_LABELS as $status => $label) {
            $count = (int) ($counts[$status] ?? 0);
            $result[] = [
                'status' => $status,
                'label' => $label,
                'count' => $count,
                'share' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, int>  $hours
     * @return array{max: int, rows: array<int, array{label: string, cells: array<int, array{hour: int, count: int, level: int}>}>}
     */
    private function buildHeatmap(Collection $rows, array $hours): array
    {
        $grid = [];
        $max = 0;

        foreach ($rows as $row) {
            $day = $row->starts_at->dayOfWeekIso;
            $hour = $row->starts_at->hour;
            $grid[$day][$hour] = ($grid[$day][$hour] ?? 0) + 1;
            $max = max($max, $grid[$day][$hour]);
        }

        $heatmapRows = [];
        foreach (self::WEEKDAYS as $iso => $label) {
            $cells = [];
            foreach ($hours as $hour) {
                $count = (int) ($grid[$iso][$hour] ?? 0);
                $level = 0;
                if ($count > 0 && $max > 0) {
                    $ratio = $count / $max;
                    $level = $ratio >= 0.75 ? 4 : ($ratio >= 0.5 ? 3 : ($ratio >= 0.25 ? 2 : 1));
                }
                $cells[] = [
                    'hour' => $hour,
                    'count' => $count,
                    'level' => $level,
                ];
            }
            $heatmapRows[] = [
                'label' => $label,
                'cells' => $cells,
            ];
        }

        return [
            'max' => $max,
            'rows' => $heatmapRows,
        ];
    }
}
