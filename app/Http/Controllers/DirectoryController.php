<?php

namespace App\Http\Controllers;

use App\Models\OpeningHour;
use App\Models\Restaurant;

class DirectoryController extends Controller
{
    public function index()
    {
        return view('directory.index');
    }

    public function show(string $slug)
    {
        $restaurant = Restaurant::published()
            ->with('openingHours')
            ->where('slug', $slug)
            ->firstOrFail();

        $hoursByDay = $restaurant->openingHours->keyBy('day_of_week');
        $dayOrder = [1, 2, 3, 4, 5, 6, 0];

        return view('directory.show', [
            'restaurant' => $restaurant,
            'hoursByDay' => $hoursByDay,
            'dayOrder' => $dayOrder,
            'dayLabels' => OpeningHour::DAYS,
        ]);
    }

    public function sitemap()
    {
        $restaurants = Restaurant::published()->orderBy('slug')->get(['slug', 'updated_at']);

        $xml = view('directory.sitemap', [
            'restaurants' => $restaurants,
        ])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
