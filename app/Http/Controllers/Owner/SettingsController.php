<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\OpeningHour;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $this->ownerOnly($request);

        return view('owner.settings', [
            'hours' => OpeningHour::all()->keyBy('day_of_week'),
            'dayOrder' => [1, 2, 3, 4, 5, 6, 0],
            'tables' => DiningTable::orderBy('seats')->orderBy('id')->get(),
            'active' => 'settings',
        ]);
    }

    public function updateHours(Request $request)
    {
        $this->ownerOnly($request);

        $rules = ['hours' => ['required', 'array']];
        foreach (array_keys(OpeningHour::DAYS) as $day) {
            $rules["hours.$day.closed"] = ['nullable', 'boolean'];
            $rules["hours.$day.opens"] = ['nullable', 'date_format:H:i'];
            $rules["hours.$day.closes"] = ['nullable', 'date_format:H:i'];
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function ($validator) use ($request) {
            foreach (array_keys(OpeningHour::DAYS) as $day) {
                if ($request->boolean("hours.$day.closed")) {
                    continue;
                }
                $opens = $request->input("hours.$day.opens");
                $closes = $request->input("hours.$day.closes");
                if (! $opens) {
                    $validator->errors()->add("hours.$day.opens", 'Please enter an opening time, or mark the day closed.');
                }
                if (! $closes) {
                    $validator->errors()->add("hours.$day.closes", 'Please enter a closing time, or mark the day closed.');
                }
                if ($opens && $closes && $closes <= $opens) {
                    $validator->errors()->add("hours.$day.closes", 'The closing time must be after the opening time.');
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        foreach (array_keys(OpeningHour::DAYS) as $day) {
            $closed = $request->boolean("hours.$day.closed");
            OpeningHour::updateOrCreate(
                ['day_of_week' => $day],
                [
                    'is_closed' => $closed,
                    'opens' => $request->input("hours.$day.opens") ?: null,
                    'closes' => $request->input("hours.$day.closes") ?: null,
                ]
            );
        }

        return redirect()->route('owner.settings')->with('success', 'Opening hours saved.');
    }

    public function storeTable(Request $request)
    {
        $this->ownerOnly($request);

        $data = $request->validate($this->tableRules());

        DiningTable::create($data);

        return redirect()->route('owner.settings')->with('success', 'Table added.');
    }

    public function updateTable(Request $request, DiningTable $table)
    {
        $this->ownerOnly($request);

        $data = $request->validate($this->tableRules($table));

        $table->update($data);

        return redirect()->route('owner.settings')->with('success', 'Table updated.');
    }

    public function destroyTable(Request $request, DiningTable $table)
    {
        $this->ownerOnly($request);

        $hasFuture = $table->bookings()
            ->where('status', '!=', 'cancelled')
            ->where('ends_at', '>', now())
            ->exists();

        if ($hasFuture) {
            return redirect()->route('owner.settings')
                ->with('error', "Cannot remove {$table->name}: it has future bookings. Cancel or move those bookings first.");
        }

        $name = $table->name;
        $table->delete();

        return redirect()->route('owner.settings')->with('success', "Table {$name} removed.");
    }

    private function tableRules(?DiningTable $table = null): array
    {
        return [
            'name' => ['required', 'string', 'max:40', Rule::unique('dining_tables', 'name')->ignore($table?->id)],
            'seats' => ['required', 'integer', 'min:1', 'max:40'],
        ];
    }

    private function ownerOnly(Request $request): void
    {
        if (! $request->user()->isOwner()) {
            abort(403);
        }
    }
}
