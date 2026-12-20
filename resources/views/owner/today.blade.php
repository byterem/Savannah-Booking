@extends('layouts.owner')

@section('title', 'Today')

@section('content')
    <h1 class="mb-5 mt-2 font-serif text-[38px] font-bold leading-tight desk:mb-6 desk:text-[42px]">Today, {{ $day->format('D j M') }}</h1>

    <livewire:day-bookings :date="$day->toDateString()" :empty-message="'No bookings yet today'" />
@endsection
