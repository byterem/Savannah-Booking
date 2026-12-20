<?php

namespace App\Livewire;

use App\Models\OpeningHour;
use App\Services\BookingService;
use Carbon\Carbon;
use Livewire\Component;

class BookingForm extends Component
{
    public ?int $restaurantId = null;

    public string $date;

    public int $partySize = 2;

    public string $time = '';

    public function mount(?string $date = null, int|string|null $partySize = null, ?string $time = null, ?int $restaurantId = null): void
    {
        $this->restaurantId = $restaurantId;
        $this->date = $this->validDate($date) ?? today()->toDateString();
        $this->partySize = max(1, min((int) config('restaurant.max_party'), (int) ($partySize ?: 2)));
        $this->time = (string) ($time ?? '');
        // Keep an old time only when the picked date still offers it.
        $this->time = $this->pickTime();
    }

    public function updatedDate(): void
    {
        $this->time = $this->pickTime();
    }

    public function updatedPartySize(): void
    {
        $this->partySize = max(1, min((int) config('restaurant.max_party'), $this->partySize));
        $this->time = $this->pickTime();
    }

    public function render()
    {
        $bookings = app(BookingService::class);
        $day = $this->validDate($this->date) ? Carbon::createFromFormat('Y-m-d', $this->date)->startOfDay() : null;
        $closed = $day === null || $bookings->hoursFor($day, $this->restaurantId) === null;
        $slots = $closed ? [] : $bookings->slotsFor($day, $this->restaurantId);

        return view('livewire.booking-form', [
            'day' => $day,
            'closed' => $closed,
            'times' => $slots,
            'hoursSummary' => OpeningHour::summary(),
            'cfg' => config('restaurant'),
        ]);
    }

    /** Keep the picked time if it is still offered, otherwise pick the first time. */
    private function pickTime(): string
    {
        $bookings = app(BookingService::class);
        $day = $this->validDate($this->date) ? Carbon::createFromFormat('Y-m-d', $this->date)->startOfDay() : null;

        if ($day === null) {
            return '';
        }

        $slots = $bookings->slotsFor($day, $this->restaurantId);

        if ($slots === []) {
            return '';
        }

        return in_array($this->time, $slots, true) ? $this->time : $slots[0];
    }

    private function validDate(?string $value): ?string
    {
        if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $value;
        }

        return null;
    }
}
