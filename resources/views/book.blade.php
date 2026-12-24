<x-layouts.guest
    :title="'Book a table at '.$restaurant->name"
    :description="'Reserve a table at '.$restaurant->name.' in '.$restaurant->area.'. '.$hoursSummary.'.'"
    :og-image="$restaurant->coverUrl()"
>
    <header class="border-b border-line bg-cream">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-page py-4 desk:px-10">
            <a href="{{ route('restaurants.show', $restaurant->slug) }}" class="font-serif text-2xl font-bold text-brand">{{ $restaurant->name }}</a>
            <span class="hidden text-sm text-muted sm:block">{{ $hoursSummary }}</span>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl px-page py-6 desk:px-10 desk:py-10">
        <h1 class="font-serif text-3xl font-bold leading-tight text-ink desk:text-4xl">Book a table</h1>
        <p class="mt-2 text-[15px] text-muted">{{ $restaurant->name }} · {{ $hoursSummary }}. Your table is held for 90 minutes.</p>

        <div
            x-data="{
                date: @js(old('date', $day->toDateString())),
                partySize: {{ (int) old('party_size', 2) }},
                time: '',
                requests: @js(old('special_requests', '')),
                channel: @js(old('reminder_channel', 'none')),
                depositFrom: {{ (int) config('restaurant.deposit_from') }},
                depositAmount: @js(number_format(config('restaurant.deposit_amount'))),
                sync(e) {
                    if (!e.target) return;
                    if (e.target.id === 'date') this.date = e.target.value;
                    if (e.target.id === 'party_size') this.partySize = Number(e.target.value) || 1;
                    if (e.target.id === 'time') this.time = e.target.value;
                    if (e.target.id === 'special_requests') this.requests = e.target.value;
                    if (e.target.name === 'reminder_channel') this.channel = e.target.value;
                }
            }"
            @input="sync($event)"
            @change="sync($event)"
            class="mt-6 grid grid-cols-1 gap-6 desk:grid-cols-[minmax(0,1fr)_320px] desk:items-start"
        >
            <form method="POST" action="{{ route('restaurants.booking.store', $restaurant->slug) }}" class="space-y-6 rounded-card border border-line bg-card p-5">
                @csrf

                <fieldset class="space-y-4">
                    <legend class="font-serif text-xl font-bold text-ink">When</legend>
                    <livewire:booking-form
                        :restaurant-id="$restaurant->id"
                        :date="old('date', $day->toDateString())"
                        :party-size="(int) old('party_size', 2)"
                        :time="old('time', '')"
                    />
                </fieldset>

                <fieldset class="space-y-4 border-t border-line pt-5">
                    <legend class="font-serif text-xl font-bold text-ink">Guest</legend>

                    <x-field label="Your name" for="name" :error="$errors->first('name')">
                        <x-input id="name" name="name" value="{{ old('name') }}" maxlength="80" required autocomplete="name" />
                    </x-field>

                    <x-field label="Phone number" for="phone" :error="$errors->first('phone')">
                        <x-input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0712 345 678" required autocomplete="tel" class="w-full sm:w-64" />
                    </x-field>

                    <x-field label="Special requests (optional)" for="special_requests" :error="$errors->first('special_requests')" hint="Allergies, a high chair, a birthday. Up to 300 characters.">
                        <textarea id="special_requests" name="special_requests" maxlength="300" rows="3" class="block min-h-24 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">{{ old('special_requests') }}</textarea>
                    </x-field>

                    <fieldset class="space-y-2">
                        <legend class="text-[15px] font-semibold text-ink">Send me reminders by</legend>
                        <div class="flex flex-wrap gap-4 text-[15px] text-ink">
                            @foreach (['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'none' => 'None'] as $value => $label)
                                <label for="reminder_channel_{{ $value }}" class="flex cursor-pointer items-center gap-2">
                                    <input id="reminder_channel_{{ $value }}" type="radio" name="reminder_channel" value="{{ $value }}" class="h-5 w-5 accent-brand" @checked(old('reminder_channel', 'none') === $value)>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-muted">SMS sends a booking message, status updates and a reminder 24 hours before. WhatsApp sends a reminder 24 hours before.</p>
                    </fieldset>
                </fieldset>

                <div class="sticky bottom-0 z-10 -mx-5 rounded-b-card border-t border-line bg-card/95 px-5 py-3 backdrop-blur-sm desk:static desk:mx-0 desk:rounded-none desk:border-t-0 desk:bg-transparent desk:p-0 desk:backdrop-blur-none">
                    <x-button class="w-full">Book my table</x-button>
                </div>
            </form>

            <aside class="rounded-card border border-line bg-card p-5 desk:sticky desk:top-8">
                <h2 class="font-serif text-xl font-bold text-ink">Booking summary</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Date</dt>
                        <dd class="font-semibold text-ink" x-text="date || '—'">{{ old('date', $day->toDateString()) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Time</dt>
                        <dd class="font-semibold text-ink" x-text="time || 'Pick a time'">Pick a time</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Party size</dt>
                        <dd class="font-semibold text-ink"><span x-text="partySize">{{ (int) old('party_size', 2) }}</span> people</dd>
                    </div>
                    <div class="border-t border-line pt-3">
                        <dt class="text-muted">Deposit</dt>
                        <dd class="mt-1 font-medium" :class="partySize >= depositFrom ? 'text-warn-ink' : 'text-ink'">
                            <span x-show="partySize >= depositFrom">KES <span x-text="depositAmount"></span> deposit required for groups of <span x-text="depositFrom"></span> or more.</span>
                            <span x-show="partySize < depositFrom">No deposit required.</span>
                        </dd>
                    </div>
                    <div class="border-t border-line pt-3">
                        <dt class="text-muted">Requests</dt>
                        <dd class="mt-1 break-words text-ink" x-text="requests.trim() || 'None'">{{ old('special_requests') ?: 'None' }}</dd>
                    </div>
                    <div class="border-t border-line pt-3">
                        <dt class="text-muted">Reminders</dt>
                        <dd class="mt-1 text-ink" x-text="channel === 'sms' ? 'By SMS: booking message, status updates and a reminder.' : (channel === 'whatsapp' ? 'By WhatsApp: a reminder 24 hours before.' : 'No reminders will be sent.')"></dd>
                    </div>
                </dl>
            </aside>
        </div>
    </main>
</x-layouts.guest>
