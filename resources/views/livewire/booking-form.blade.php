<div>
    <x-field label="Date" for="date" :error="$errors->first('date')" hint="Times can change with the day. Pick a date to see the free times.">
        <x-input id="date" type="date" name="date" value="{{ $date }}" min="{{ now()->toDateString() }}" required wire:model.live="date" />
    </x-field>

    <x-field
        label="How many people?"
        for="party_size"
        :error="$errors->first('party_size')"
        :hint="'Groups of '.$cfg['deposit_from'].' or more pay a KES '.number_format($cfg['deposit_amount']).' deposit.'"
        class="mt-5"
    >
        <select id="party_size" name="party_size" required wire:model.live="partySize" class="block min-h-12 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
            @for ($i = 1; $i <= $cfg['max_party']; $i++)
                <option value="{{ $i }}" @selected($partySize == $i)>{{ $i }}</option>
            @endfor
        </select>
    </x-field>

    @if ($closed)
        <p class="mt-5 rounded-xl bg-warn-bg px-3.5 py-3 text-[15px] text-warn-ink">We are closed on this day. Please pick another day.</p>
    @else
        <x-field label="Time" for="time" :error="$errors->first('time')" class="mt-5">
            <div wire:loading.remove wire:target="date,partySize">
                <select id="time" name="time" required class="block min-h-12 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                    @foreach ($times as $option)
                        <option value="{{ $option }}" @selected($time === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Skeleton placeholder while the time list loads for a new date or party size. --}}
            <div wire:loading wire:target="date,partySize" role="status" aria-live="polite" class="space-y-2">
                <div class="skeleton h-12 w-full rounded-field"></div>
                <div class="flex items-center gap-2 text-sm text-muted">
                    <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                    </svg>
                    Checking free times…
                </div>
            </div>
        </x-field>
    @endif
</div>
