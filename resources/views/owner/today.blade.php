@extends('layouts.owner')

@section('title', 'Today')

@section('content')
    <div class="mb-5 mt-2 flex flex-wrap items-center justify-between gap-3 desk:mb-6">
        <h1 class="font-serif text-[38px] font-bold leading-tight desk:text-[42px]">Today, {{ $day->format('D j M') }}</h1>
        <x-button :href="route('owner.bookings.create')" class="w-full desk:w-auto">Add booking</x-button>
    </div>

    <livewire:day-bookings :date="$day->toDateString()" :empty-message="'No bookings yet today'" :status-actions="true" />
@endsection
