@extends('layouts.owner')

@section('title', 'Calendar')

@section('content')
    <h1>Calendar</h1>

    <form method="GET" action="{{ route('owner.calendar') }}" class="date-picker">
        <label for="date">Pick a date</label>
        <input id="date" type="date" name="date" value="{{ $day->toDateString() }}">
        <button type="submit" class="btn btn-primary">Show</button>
        @error('date')<div class="error">{{ $message }}</div>@enderror
    </form>

    <p class="day-label" style="font-size: 18px; font-weight: 600; margin: 0 0 14px;">{{ $day->format('l j F Y') }}</p>

    <div class="stats">
        <div class="stat">
            <b>{{ $stats['bookings'] }}</b>
            <span>bookings</span>
        </div>
        <div class="stat">
            <b>{{ $stats['guests'] }}</b>
            <span>guests</span>
        </div>
        <div class="stat tables-stat">
            <b>{{ $stats['tables_in_use'] }} of {{ \App\Models\DiningTable::count() }}</b>
            <span>tables in use</span>
        </div>
        <div class="stat">
            <b>{{ $stats['to_confirm'] }}</b>
            <span>to confirm</span>
        </div>
    </div>

    @include('owner._bookings', ['bookings' => $bookings, 'day' => $day, 'includeDate' => true])
@endsection
