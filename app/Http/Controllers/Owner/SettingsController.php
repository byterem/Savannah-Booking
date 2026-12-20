<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\OpeningHour;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $this->ownerOnly($request);

        try {
            return view('owner.settings', [
                'hours' => OpeningHour::where('restaurant_id', $request->user()->restaurant_id)->get()->keyBy('day_of_week'),
                'dayOrder' => [1, 2, 3, 4, 5, 6, 0],
                'tables' => DiningTable::where('restaurant_id', $request->user()->restaurant_id)->orderBy('seats')->orderBy('id')->get(),
                'active' => 'settings',
            ]);
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner settings page failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not load settings. Please try again.');
        }
    }

    public function updateHours(Request $request)
    {
        $this->ownerOnly($request);

        try {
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
                    ['restaurant_id' => $request->user()->restaurant_id, 'day_of_week' => $day],
                    [
                        'is_closed' => $closed,
                        'opens' => $request->input("hours.$day.opens") ?: null,
                        'closes' => $request->input("hours.$day.closes") ?: null,
                    ]
                );
            }

            return redirect()->route('owner.settings')->with('success', 'Opening hours saved.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner update hours failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'Could not save opening hours. Please try again.');
        }
    }

    public function storeTable(Request $request)
    {
        $this->ownerOnly($request);

        try {
            $data = $request->validate($this->tableRules());

            DiningTable::create(array_merge($data, [
                'restaurant_id' => $request->user()->restaurant_id,
            ]));

            return redirect()->route('owner.settings')->with('success', 'Table added.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner store table failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'Could not add the table. Please try again.');
        }
    }

    public function updateTable(Request $request, DiningTable $table)
    {
        $this->ownerOnly($request);

        try {
            $data = $request->validate($this->tableRules($table));

            $table->update($data);

            return redirect()->route('owner.settings')->with('success', 'Table updated.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner update table failed', [
                'user_id' => auth()->id(),
                'table_id' => $table->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'Could not update the table. Please try again.');
        }
    }

    public function destroyTable(Request $request, DiningTable $table)
    {
        $this->ownerOnly($request);

        try {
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
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Owner destroy table failed', [
                'user_id' => auth()->id(),
                'table_id' => $table->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not remove the table. Please try again.');
        }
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
