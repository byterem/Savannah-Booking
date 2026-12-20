@extends('layouts.owner')

@section('title', 'Add booking')

@section('content')
    <h1 class="mb-2 mt-2 font-serif text-[38px] font-bold leading-tight desk:text-[42px]">Add booking</h1>
    <p class="mb-5 text-[15px] text-muted">For phone and WhatsApp bookings. The booking is confirmed straight away.</p>

    <form method="POST" action="{{ route('owner.bookings.store') }}" class="max-w-xl space-y-5 rounded-card border border-line bg-card p-5">
        @csrf

        <livewire:booking-form
            :date="old('date', $day->toDateString())"
            :party-size="(int) old('party_size', 2)"
            :time="old('time', '')"
        />

        <x-field label="Your name" for="name" :error="$errors->first('name')">
            <x-input id="name" name="name" value="{{ old('name') }}" maxlength="80" required autocomplete="off" />
        </x-field>

        <x-field label="Phone number" for="phone" :error="$errors->first('phone')">
            <x-input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0712 345 678" required autocomplete="off" />
        </x-field>

        <x-field label="Special requests (optional)" for="special_requests" :error="$errors->first('special_requests')" hint="Allergies, a high chair, a birthday. Up to 300 characters.">
            <textarea id="special_requests" name="special_requests" maxlength="300" rows="3" class="block min-h-24 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">{{ old('special_requests') }}</textarea>
        </x-field>

        <label for="reminder_consent" class="flex cursor-pointer items-start gap-3 text-[15px] text-ink">
            <input type="hidden" name="reminder_consent" value="0">
            <input id="reminder_consent" type="checkbox" name="reminder_consent" value="1" class="mt-0.5 h-5 w-5 shrink-0 accent-brand" @checked(old('reminder_consent'))>
            <span>Guest agreed to a reminder</span>
        </label>

        <p class="text-sm text-muted">Source: Staff</p>

        <x-button class="w-full desk:w-auto">Add booking</x-button>
    </form>
@endsection
