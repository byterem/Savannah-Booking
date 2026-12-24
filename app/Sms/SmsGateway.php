<?php

namespace App\Sms;

interface SmsGateway
{
    /**
     * Send one SMS. $context holds only the booking id and message type for logging.
     *
     * @param  array{booking_id?: int, type?: string}  $context
     */
    public function send(string $to, string $message, array $context = []): SmsResult;
}
