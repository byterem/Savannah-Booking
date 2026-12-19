@extends('layouts.owner')

@section('title', 'Today')

@section('content')
    <h1 class="mb-5 mt-2 font-serif text-[38px] font-bold leading-tight desk:mb-6 desk:text-[42px]">Today, {{ $day->format('D j M') }}</h1>

    <x-day-stats :stats="$stats" />

    @include('owner._bookings', ['bookings' => $bookings, 'day' => $day, 'includeDate' => false])
@endsection
