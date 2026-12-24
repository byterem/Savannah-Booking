<?php

namespace App\Services;

use App\Jobs\SendBookingSms;
use App\Jobs\SendBookingStatusSms;
use App\Models\Booking;
use App\Models\SmsLog;
use App\Sms\SmsGateway;
use App\Sms\SmsResult;
use App\Support\Phone;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsService
{
    /**
     * Apply channel, phone, per-booking and daily caps, then send one SMS.
     */
    public function sendForBooking(Booking $booking, string $type, string $message): SmsResult
    {
        if ($booking->reminder_channel !== 'sms') {
            return $this->recordSkipped($booking, $type, 'no_sms_choice');
        }

        $to = Phone::sms($booking->phone);
        if ($to === null) {
            return $this->recordSkipped($booking, $type, 'invalid_phone');
        }

        $maxPerBooking = (int) config('sms.max_per_booking', 3);
        $sentForBooking = SmsLog::where('booking_id', $booking->id)
            ->where('status', 'sent')
            ->count();

        if ($sentForBooking >= $maxPerBooking) {
            return $this->recordSkipped($booking, $type, 'booking_cap');
        }

        [$dayStart, $dayEnd] = $this->todayWindow();
        $dailyCap = (int) config('sms.daily_cap', 300);

        $sentToday = SmsLog::where('status', 'sent')
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->count();

        if ($sentToday >= $dailyCap) {
            $this->warnDailyCapOnce($dayStart, $dayEnd, $dailyCap);

            return $this->recordSkipped($booking, $type, 'daily_cap');
        }

        $result = app(SmsGateway::class)->send($to, $message, [
            'booking_id' => $booking->id,
            'type' => $type,
        ]);

        SmsLog::create([
            'booking_id' => $booking->id,
            'type' => $type,
            'status' => $result->status,
            'provider_message_id' => $result->providerMessageId,
            'error_code' => $result->errorCode,
            'error_detail' => $result->errorDetail,
        ]);

        return $result;
    }

    /** Queue the booking SMS. A failed or slow call never stops the booking. */
    public function queueBookingSms(Booking $booking): void
    {
        if ($booking->reminder_channel !== 'sms' || $booking->plainCancelToken === null) {
            return;
        }

        try {
            SendBookingSms::dispatch($booking->id, $booking->plainCancelToken);
        } catch (Throwable $e) {
            Log::warning('SMS booking message could not be queued', [
                'booking_id' => $booking->id,
                'error' => $e::class,
            ]);
        }
    }

    /** Queue a staff status SMS. A failed or slow call never stops the status change. */
    public function queueStatusSms(Booking $booking, string $status): void
    {
        if ($booking->reminder_channel !== 'sms') {
            return;
        }

        try {
            SendBookingStatusSms::dispatch($booking->id, $status);
        } catch (Throwable $e) {
            Log::warning('SMS status message could not be queued', [
                'booking_id' => $booking->id,
                'error' => $e::class,
            ]);
        }
    }

    private function recordSkipped(Booking $booking, string $type, string $errorCode): SmsResult
    {
        SmsLog::create([
            'booking_id' => $booking->id,
            'type' => $type,
            'status' => 'skipped',
            'error_code' => $errorCode,
        ]);

        return SmsResult::skipped($errorCode);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function todayWindow(): array
    {
        $timezone = (string) config('sms.timezone', 'Africa/Nairobi');
        $now = Carbon::now($timezone);

        return [$now->copy()->startOfDay(), $now->copy()->endOfDay()];
    }

    private function warnDailyCapOnce(Carbon $dayStart, Carbon $dayEnd, int $cap): void
    {
        $key = 'sms_daily_cap_warning:'.$dayStart->toDateString();

        if (Cache::add($key, true, $dayEnd)) {
            Log::warning('Daily SMS cap reached. SMS messages are skipped.', [
                'cap' => $cap,
                'date' => $dayStart->toDateString(),
            ]);
        }
    }
}
