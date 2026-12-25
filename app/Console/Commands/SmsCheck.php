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
        $requestUsername = $username === ''
            ? ''
            : ($mode === 'sandbox' ? 'sandbox' : $username);
        $endpoint = config('sms.endpoints', [])[$mode] ?? null;
        $host = is_string($endpoint) ? parse_url($endpoint, PHP_URL_HOST) : null;
        $path = is_string($endpoint) ? parse_url($endpoint, PHP_URL_PATH) : null;

        $this->line('SMS mode: '.$mode);
        $this->line('Username: '.($requestUsername !== '' ? $requestUsername : '(not set)'));
        $this->line('Endpoint host: '.($host ?: '(not set)'));
        $this->line('Endpoint path: '.($path ?: '(not set)'));
        $this->line('API key set: '.($apiKey !== '' ? 'yes' : 'no').' (length '.strlen($apiKey).')');
        $this->line('Sender ID set: '.($senderId !== '' ? 'yes' : 'no'));
        $this->line('Config cached: '.($this->laravel->configurationIsCached() ? 'yes' : 'no'));

        return self::SUCCESS;
    }
}
