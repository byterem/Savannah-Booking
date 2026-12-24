<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SmsCheck extends Command
{
    protected $signature = 'sms:check';

    protected $description = 'Show the SMS settings without printing the API key or any phone number';

    public function handle(): int
    {
        $mode = (string) config('sms.mode', 'log');
        $username = trim((string) config('sms.username', ''));
        $apiKey = trim((string) config('sms.api_key', ''));
        $senderId = trim((string) config('sms.sender_id', ''));

        $this->line('SMS mode: '.$mode);
        $this->line('Username: '.($username !== '' ? $username : '(not set)'));
        $this->line('API key set: '.($apiKey !== '' ? 'yes' : 'no').' (length '.strlen($apiKey).')');
        $this->line('Sender ID set: '.($senderId !== '' ? 'yes' : 'no'));
        $this->line('Config cached: '.($this->laravel->configurationIsCached() ? 'yes' : 'no'));

        return self::SUCCESS;
    }
}
