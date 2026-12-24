<?php

namespace App\Providers;

use App\Sms\AfricasTalkingGateway;
use App\Sms\LogSmsGateway;
use App\Sms\SmsGateway;
use App\Support\Phone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Resolve the gateway on each use, so config changes (and tests) take effect.
        $this->app->bind(SmsGateway::class, function () {
            $mode = (string) config('sms.mode', 'log');

            return $mode === 'log'
                ? new LogSmsGateway
                : new AfricasTalkingGateway($mode);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            // The live site only uses HTTPS, and errors never show stack traces.
            URL::forceScheme('https');
            config(['app.debug' => false]);
        }

        // Booking form abuse control per phone number. The per-IP limit is on the route.
        RateLimiter::for('booking-phone', function (Request $request) {
            $raw = trim((string) $request->input('phone'));
            $key = $raw !== ''
                ? hash('sha256', Phone::whatsapp($raw))
                : 'ip:'.$request->ip();

            return Limit::perMinutes(
                (int) config('restaurant.booking_phone_window_minutes', 10),
                (int) config('restaurant.booking_phone_limit', 5),
            )->by('booking-phone:'.$key);
        });
    }
}
