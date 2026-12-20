@extends('layouts.owner')

@section('title', 'Today')

@section('content')
    <div class="mb-5 mt-2 flex flex-wrap items-center justify-between gap-3 desk:mb-6">
        <h1 class="font-serif text-[34px] font-bold leading-tight desk:text-[38px]">Today, {{ $day->format('D j M') }}</h1>
        <x-button :href="route('owner.bookings.create')" class="w-full desk:w-auto">Add booking</x-button>
    </div>

    <div class="grid grid-cols-1 gap-6 desk:grid-cols-[minmax(0,1fr)_280px] desk:items-start">
        <div class="min-w-0">
            <livewire:day-bookings :date="$day->toDateString()" :empty-message="'No bookings yet today'" :status-actions="true" />
        </div>

        <aside class="rounded-card border border-line bg-card p-4">
            <h2 class="font-serif text-xl font-bold text-ink">Coming up</h2>
            <p class="mt-0.5 text-xs text-muted">Next 7 days</p>
            <ul class="mt-3 divide-y divide-line">
                @foreach ($comingUp as $upcoming)
                    <li>
                        <a href="{{ route('owner.calendar', ['date' => $upcoming['date']->toDateString()]) }}"
                            class="flex items-center justify-between gap-3 rounded-field px-1 py-2.5 transition-all duration-150 ease-out hover:translate-x-0.5 hover:bg-cream active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/50">
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-ink">{{ $upcoming['date']->format('D j M') }}</span>
                                <span class="block text-xs text-muted">
                                    {{ $upcoming['bookings'] }} {{ $upcoming['bookings'] === 1 ? 'booking' : 'bookings' }} · {{ $upcoming['guests'] }} {{ $upcoming['guests'] === 1 ? 'guest' : 'guests' }}
                                </span>
                            </span>
                            <span class="shrink-0 text-xs font-semibold text-brand">View →</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
@endsection
