@extends('layouts.owner')

@section('title', 'Calendar')

@section('content')
    <h1 class="mb-5 mt-2 font-serif text-[38px] font-bold leading-tight desk:mb-6 desk:text-[42px]">Calendar</h1>

    <form method="GET" action="{{ route('owner.calendar') }}" class="mb-6 flex flex-wrap items-end gap-2 desk:gap-3">
        <x-field label="Pick a date" for="date" :error="$errors->first('date')" class="w-full desk:w-auto">
            <x-input id="date" type="date" name="date" value="{{ $day->toDateString() }}" class="min-w-[160px] desk:w-auto" />
        </x-field>
        <x-button class="w-auto px-6">Show</x-button>
    </form>

    <p class="mb-3.5 text-lg font-semibold">{{ $day->format('l j F Y') }}</p>

    <x-day-stats :stats="$stats" />

    @include('owner._bookings', ['bookings' => $bookings, 'day' => $day, 'includeDate' => true])
@endsection
