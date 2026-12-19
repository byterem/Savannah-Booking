@extends('layouts.owner')

@section('title', 'Today')

@section('content')
    <h1>Today, {{ $day->format('D j M') }}</h1>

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

    @include('owner._bookings', ['bookings' => $bookings, 'day' => $day, 'includeDate' => false])
@endsection
