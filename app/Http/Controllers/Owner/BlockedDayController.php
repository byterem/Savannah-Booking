<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\BlockedDay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class BlockedDayController extends Controller
{
    public function store(Request $request)
    {
        if (! $request->user()->isOwner()) {
            abort(403);
        }

        try {
            $data = $request->validate([
                'date' => ['required', 'date_format:Y-m-d'],
                'reason' => ['nullable', 'string', 'max:80'],
            ]);

            if (BlockedDay::withoutGlobalScopes()->where('restaurant_id', $request->user()->restaurant_id)->where('date', $data['date'])->exists()) {
                return redirect()->route('owner.calendar', ['date' => $data['date']])
                    ->with('error', 'That day is already blocked.');
            }

            BlockedDay::create([
                'restaurant_id' => $request->user()->restaurant_id,
                'date' => $data['date'],
                'reason' => $data['reason'] ?? null,
            ]);

            return redirect()->route('owner.calendar', ['date' => $data['date']])
                ->with('success', 'Day blocked. The booking form will refuse this date.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner block day failed', [
                'user_id' => auth()->id(),
                'date' => $request->input('date'),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not block that day. Please try again.');
        }
    }

    public function destroy(Request $request, BlockedDay $blockedDay)
    {
        if (! $request->user()->isOwner()) {
            abort(403);
        }

        try {
            $date = $blockedDay->date->toDateString();
            $blockedDay->delete();

            return redirect()->route('owner.calendar', ['date' => $date])
                ->with('success', 'Block removed. That day can be booked again.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner remove block day failed', [
                'user_id' => auth()->id(),
                'blocked_day_id' => $blockedDay->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not remove the block. Please try again.');
        }
    }
}
