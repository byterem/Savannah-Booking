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

    @if ($blockedToday)
        <div class="mb-5 rounded-card border border-warn-ink/30 bg-warn-bg p-4 text-warn-ink">
            <p class="font-semibold">This day is blocked{{ $blockedToday->reason ? ': '.$blockedToday->reason : '' }}.</p>
            <p class="mt-1 text-sm">The booking form refuses this date.</p>

            @php($dayBookings = $bookings->where('status', '!=', 'cancelled'))
            @if ($dayBookings->isNotEmpty())
                <p class="mt-3 text-sm font-semibold">These bookings are still on this day. They are not cancelled.</p>
                <ul class="mt-2 space-y-2 text-[15px] text-ink">
                    @foreach ($dayBookings as $booking)
                        <li class="flex flex-wrap items-center gap-2 rounded-field bg-card px-3 py-2">
                            <span class="font-semibold">{{ $booking->starts_at->format('g:i A') }} · {{ $booking->name }}</span>
                            <span class="text-muted">{{ $booking->party_size }} people · {{ $booking->phone }}</span>
                            <span class="ml-auto"><x-badge :status="$booking->status" /></span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-sm">Please call the guests or cancel each booking below.</p>
            @else
                <p class="mt-3 text-sm">No bookings on this day.</p>
            @endif
        </div>
    @endif

    <x-day-stats :stats="$stats" />

    @include('owner._bookings', ['bookings' => $bookings, 'day' => $day, 'includeDate' => true])

    @if (auth()->user()->isOwner())
        <section class="mt-8 rounded-card border border-line bg-card p-5">
            <h2 class="font-serif text-2xl font-bold text-ink">Block a day</h2>
            <p class="mt-1 text-sm text-muted">The booking form will refuse this date. Bookings already on the date stay as they are.</p>

            <form method="POST" action="{{ route('owner.blocked-days.store') }}" class="mt-4 space-y-4">
                @csrf
                <x-field label="Date" for="block-date" :error="$errors->first('date')">
                    <x-input id="block-date" type="date" name="date" value="{{ old('date') }}" required />
                </x-field>
                <x-field label="Reason (optional)" for="reason" :error="$errors->first('reason')">
                    <x-input id="reason" name="reason" value="{{ old('reason') }}" maxlength="80" placeholder="Private event" />
                </x-field>
                <x-button class="w-full desk:w-auto">Block this day</x-button>
            </form>

            @if ($blockedDays->isNotEmpty())
                <h3 class="mt-6 text-base font-semibold text-ink">Blocked days</h3>
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($blockedDays as $block)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>
                                {{ $block->date->format('D j M Y') }}
                                @if ($block->reason)
                                    <span class="text-muted">· {{ $block->reason }}</span>
                                @endif
                            </span>
                            <form method="POST" action="{{ route('owner.blocked-days.destroy', $block) }}">
                                @csrf
                                @method('DELETE')
                                <x-button variant="secondary" class="w-auto px-4 py-2 text-sm">Remove</x-button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
@endsection
