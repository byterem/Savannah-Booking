<x-layouts.guest title="Book a table">
    <header class="border-b border-line bg-cream">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-page py-4 desk:px-10">
            <span class="font-serif text-2xl font-bold text-brand">Savannah Grill</span>
            <span class="hidden text-sm text-muted sm:block">{{ $hoursSummary }}</span>
        </div>
    </header>

    <main class="mx-auto w-full max-w-md px-page py-6 desk:py-10">
        <h1 class="font-serif text-3xl font-bold leading-tight text-ink desk:text-4xl">Book a table</h1>
        <p class="mt-2 text-[15px] text-muted">{{ $hoursSummary }}. Your table is held for 90 minutes.</p>

        <form method="POST" action="{{ route('booking.store') }}" class="mt-6 space-y-5 rounded-card border border-line bg-card p-5">
            @csrf

            <livewire:booking-form
                :date="old('date', $day->toDateString())"
                :party-size="(int) old('party_size', 2)"
                :time="old('time', '')"
            />

            <x-field label="Your name" for="name" :error="$errors->first('name')">
                <x-input id="name" name="name" value="{{ old('name') }}" maxlength="80" required autocomplete="name" />
            </x-field>

            <x-field label="Phone number" for="phone" :error="$errors->first('phone')">
                <x-input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0712 345 678" required autocomplete="tel" />
            </x-field>

            <x-field label="Special requests (optional)" for="special_requests" :error="$errors->first('special_requests')" hint="Allergies, a high chair, a birthday. Up to 300 characters.">
                <textarea id="special_requests" name="special_requests" maxlength="300" rows="3" class="block min-h-24 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">{{ old('special_requests') }}</textarea>
            </x-field>

            <label for="reminder_consent" class="flex cursor-pointer items-start gap-3 text-[15px] text-ink">
                <input type="hidden" name="reminder_consent" value="0">
                <input id="reminder_consent" type="checkbox" name="reminder_consent" value="1" class="mt-0.5 h-5 w-5 shrink-0 accent-brand" @checked(old('reminder_consent'))>
                <span>Send me a WhatsApp reminder</span>
            </label>

            <x-button class="w-full">Book my table</x-button>
        </form>
    </main>
</x-layouts.guest>
