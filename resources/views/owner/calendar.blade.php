@extends('layouts.owner')

@section('title', 'Calendar')

@section('content')
    <div class="mb-5 mt-2 flex flex-wrap items-center justify-between gap-3 desk:mb-6">
        <h1 class="font-serif text-[34px] font-bold leading-tight desk:text-[38px]">Calendar</h1>
        <x-button :href="route('owner.bookings.create')" class="w-full desk:w-auto">Add booking</x-button>
    </div>

    <div class="grid grid-cols-1 gap-6 desk:grid-cols-[minmax(0,1fr)_320px] desk:items-start">
        <div class="min-w-0">
            <livewire:day-bookings :date="$day->toDateString()" :show-picker="true" :empty-message="'No bookings for this day.'" />
        </div>

        <aside class="space-y-6">
            <section class="rounded-card border border-line bg-card p-4">
                <h2 class="font-serif text-xl font-bold text-ink">Next 7 days</h2>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4 desk:grid-cols-2">
                    @foreach ($weekStrip as $item)
                        @php($isSelected = $item['date']->isSameDay($day))
                        <a href="{{ route('owner.calendar', ['date' => $item['date']->toDateString()]) }}"
                            class="flex flex-col rounded-field border px-3 py-2 text-left transition-all duration-150 ease-out active:scale-[0.97] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/50 {{ $isSelected ? 'border-brand bg-brand-soft text-brand shadow-sm' : 'border-line bg-cream/50 text-ink hover:-translate-y-0.5 hover:border-brand/40 hover:bg-cream' }}">
                            <span class="text-xs font-semibold uppercase tracking-wide {{ $isSelected ? 'text-brand' : 'text-muted' }}">{{ $item['date']->format('D') }}</span>
                            <span class="text-sm font-bold">{{ $item['date']->format('j M') }}</span>
                            <span class="mt-0.5 text-xs {{ $isSelected ? 'text-brand' : 'text-muted' }}">
                                {{ $item['bookings'] }} {{ $item['bookings'] === 1 ? 'booking' : 'bookings' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            @if (auth()->user()->isOwner())
                @if ($blockedDays->isNotEmpty())
                    <section class="rounded-card border border-line bg-card p-4">
                        <h2 class="font-serif text-xl font-bold text-ink">Blocked days</h2>
                        <ul class="mt-2 divide-y divide-line">
                            @foreach ($blockedDays as $block)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                    <span class="min-w-0 break-words text-sm">
                                        <span class="font-semibold">{{ $block->date->format('D j M Y') }}</span>
                                        @if ($block->reason)
                                            <span class="block text-muted">{{ $block->reason }}</span>
                                        @endif
                                    </span>
                                    <form method="POST" action="{{ route('owner.blocked-days.destroy', $block) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-button variant="secondary" class="min-h-9 w-auto px-3 py-1.5 text-xs">Remove</x-button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="rounded-card border border-line bg-card p-4">
                    <h2 class="font-serif text-xl font-bold text-ink">Block a day</h2>
                    <p class="mt-1 text-xs text-muted">The booking form will refuse this date. Bookings already on the date stay as they are.</p>

                    <form method="POST" action="{{ route('owner.blocked-days.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <x-field label="Date" for="block-date" :error="$errors->first('date')">
                            <x-input id="block-date" type="date" name="date" value="{{ old('date') }}" required class="w-48 min-w-0" />
                        </x-field>
                        <x-field label="Reason (optional)" for="reason" :error="$errors->first('reason')">
                            <x-input id="reason" name="reason" value="{{ old('reason') }}" maxlength="80" placeholder="Private event" />
                        </x-field>
                        <x-button class="w-full">Block this day</x-button>
                    </form>
                </section>
            @endif
        </aside>
    </div>
@endsection
