@extends('layouts.owner')

@section('title', 'Calendar')

@section('content')
    <div class="mb-5 mt-2 flex flex-wrap items-center justify-between gap-3 desk:mb-6">
        <h1 class="font-serif text-[38px] font-bold leading-tight desk:text-[42px]">Calendar</h1>
        <x-button :href="route('owner.bookings.create')" class="w-full desk:w-auto">Add booking</x-button>
    </div>

    <livewire:day-bookings :date="$day->toDateString()" :show-picker="true" :empty-message="'No bookings for this day.'" />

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
                            <span class="min-w-0 break-words">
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
