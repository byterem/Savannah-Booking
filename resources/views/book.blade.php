<x-layouts.guest title="Book a table">
    <header class="border-b border-line bg-cream">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-page py-4 desk:px-10">
            <span class="font-serif text-2xl font-bold text-brand">Savannah Grill</span>
            <span class="hidden text-sm text-muted sm:block">Open Tuesday to Sunday, 11:00 to 22:00</span>
        </div>
    </header>

    <main class="mx-auto w-full max-w-md px-page py-6 desk:py-10">
        <h1 class="font-serif text-3xl font-bold leading-tight text-ink desk:text-4xl">Book a table</h1>
        <p class="mt-2 text-[15px] text-muted">Open Tuesday to Sunday, 11:00 to 22:00. Your table is held for 90 minutes.</p>

        <form method="POST" action="{{ route('booking.store') }}" class="mt-6 space-y-5 rounded-card border border-line bg-card p-5">
            @csrf

            <x-field label="Date" for="date" :error="$errors->first('date')">
                <x-input id="date" type="date" name="date" value="{{ old('date') }}" min="{{ now()->toDateString() }}" required />
            </x-field>

            <x-field
                label="How many people?"
                for="party_size"
                :error="$errors->first('party_size')"
                :hint="'Groups of '.$cfg['deposit_from'].' or more pay a KES '.number_format($cfg['deposit_amount']).' deposit.'"
            >
                <select id="party_size" name="party_size" required class="block min-h-12 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                    @for ($i = 1; $i <= $cfg['max_party']; $i++)
                        <option value="{{ $i }}" @selected(old('party_size', 2) == $i)>{{ $i }}</option>
                    @endfor
                </select>
            </x-field>

            <x-field label="Time" for="time" :error="$errors->first('time')">
                <select id="time" name="time" required class="block min-h-12 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                    @foreach ($slots as $slot)
                        <option value="{{ $slot }}" @selected(old('time') === $slot)>{{ $slot }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field label="Your name" for="name" :error="$errors->first('name')">
                <x-input id="name" name="name" value="{{ old('name') }}" maxlength="80" required autocomplete="name" />
            </x-field>

            <x-field label="Phone number" for="phone" :error="$errors->first('phone')">
                <x-input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0712 345 678" required autocomplete="tel" />
            </x-field>

            <x-button class="w-full">Book my table</x-button>
        </form>
    </main>
</x-layouts.guest>
