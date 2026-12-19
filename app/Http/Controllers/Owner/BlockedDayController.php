<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\BlockedDay;
use Illuminate\Http\Request;

class BlockedDayController extends Controller
{
    public function store(Request $request)
    {
        if (! $request->user()->isOwner()) {
            abort(403);
        }

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:80'],
        ]);

        if (BlockedDay::where('date', $data['date'])->exists()) {
            return redirect()->route('owner.calendar', ['date' => $data['date']])
                ->with('error', 'That day is already blocked.');
        }

        BlockedDay::create([
            'date' => $data['date'],
            'reason' => $data['reason'] ?? null,
        ]);

        return redirect()->route('owner.calendar', ['date' => $data['date']])
            ->with('success', 'Day blocked. The booking form will refuse this date.');
    }

    public function destroy(Request $request, BlockedDay $blockedDay)
    {
        if (! $request->user()->isOwner()) {
            abort(403);
        }

        $date = $blockedDay->date->toDateString();
        $blockedDay->delete();

        return redirect()->route('owner.calendar', ['date' => $date])
            ->with('success', 'Block removed. That day can be booked again.');
    }
}
