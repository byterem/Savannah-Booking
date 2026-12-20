<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StaffSessionTimeout
{
    /** Log a staff member out after this many minutes without a request. */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $last = $request->session()->get('staff_last_activity');
            $timeout = (int) config('restaurant.staff_session_timeout_minutes', 120) * 60;

            if ($last !== null && now()->getTimestamp() - $last > $timeout) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Your session ended after 2 hours of no activity. Please log in again.',
                ]);
            }

            $request->session()->put('staff_last_activity', now()->getTimestamp());
        }

        return $next($request);
    }
}
