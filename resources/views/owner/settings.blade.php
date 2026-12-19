@extends('layouts.owner')

@section('title', 'Settings')

@section('content')
    <h1 class="mb-5 mt-2 font-serif text-[38px] font-bold leading-tight desk:mb-6 desk:text-[42px]">Settings</h1>

    <section class="rounded-card border border-line bg-card p-5">
        <h2 class="font-serif text-2xl font-bold text-ink">Opening hours</h2>
        <p class="mt-1 text-sm text-muted">The last booking time still ends before closing, allowing 90 minutes at the table.</p>

        <form method="POST" action="{{ route('owner.settings.hours.update') }}" class="mt-4 space-y-3">
            @csrf
            @method('PUT')

            @foreach ($dayOrder as $day)
                @php($hour = $hours[$day] ?? null)
                <div class="rounded-field border border-line p-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="text-[15px] font-semibold text-ink">{{ \App\Models\OpeningHour::label($day) }}</span>
                        <label class="flex min-h-11 cursor-pointer items-center gap-2 text-[15px]">
                            <input type="hidden" name="hours[{{ $day }}][closed]" value="0">
                            <input type="checkbox" name="hours[{{ $day }}][closed]" value="1" class="h-5 w-5 accent-brand" @checked(old("hours.$day.closed", $hour->is_closed ?? false))>
                            Closed
                        </label>
                    </div>
                    <div class="mt-2 flex flex-wrap items-start gap-3">
                        <x-field label="Opens" for="opens-{{ $day }}" :error="$errors->first('hours.'.$day.'.opens')" class="min-w-0 flex-1">
                            <x-input id="opens-{{ $day }}" type="time" name="hours[{{ $day }}][opens]" value="{{ old('hours.'.$day.'.opens', $hour->opens ?? '') }}" />
                        </x-field>
                        <x-field label="Closes" for="closes-{{ $day }}" :error="$errors->first('hours.'.$day.'.closes')" class="min-w-0 flex-1">
                            <x-input id="closes-{{ $day }}" type="time" name="hours[{{ $day }}][closes]" value="{{ old('hours.'.$day.'.closes', $hour->closes ?? '') }}" />
                        </x-field>
                    </div>
                </div>
            @endforeach

            <x-button class="w-full desk:w-auto">Save hours</x-button>
        </form>
    </section>

    <section class="mt-6 rounded-card border border-line bg-card p-5">
        <h2 class="font-serif text-2xl font-bold text-ink">Tables</h2>
        <p class="mt-1 text-sm text-muted">A table with future bookings cannot be removed.</p>

        @if ($errors->hasAny(['name', 'seats']))
            <div class="mt-4 rounded-xl bg-warn-bg px-3.5 py-3 text-[15px] text-warn-ink">
                {{ $errors->first('name') ?: $errors->first('seats') }}
            </div>
        @endif

        <div class="mt-4 space-y-3">
            @foreach ($tables as $table)
                <div class="rounded-field border border-line p-3">
                    <form method="POST" action="{{ route('owner.settings.tables.update', $table) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        @method('PUT')
                        <x-field label="Name" for="name-{{ $table->id }}" class="min-w-0 flex-1">
                            <x-input id="name-{{ $table->id }}" name="name" value="{{ $table->name }}" maxlength="40" required />
                        </x-field>
                        <x-field label="Seats" for="seats-{{ $table->id }}" class="w-24">
                            <x-input id="seats-{{ $table->id }}" type="number" name="seats" value="{{ $table->seats }}" min="1" max="40" required />
                        </x-field>
                        <x-button variant="secondary" class="w-full px-4 desk:w-auto">Save</x-button>
                    </form>
                    <form method="POST" action="{{ route('owner.settings.tables.destroy', $table) }}" class="mt-2">
                        @csrf
                        @method('DELETE')
                        <x-button variant="secondary" class="w-full px-4 desk:w-auto">Remove</x-button>
                    </form>
                </div>
            @endforeach
        </div>

        <h3 class="mt-6 text-base font-semibold text-ink">Add a table</h3>
        <form method="POST" action="{{ route('owner.settings.tables.store') }}" class="mt-3 space-y-4">
            @csrf
            <x-field label="Table name" for="new-name">
                <x-input id="new-name" name="name" value="{{ old('name') }}" maxlength="40" placeholder="Table 13" required />
            </x-field>
            <x-field label="Seats" for="new-seats">
                <x-input id="new-seats" type="number" name="seats" value="{{ old('seats', 2) }}" min="1" max="40" required />
            </x-field>
            <x-button class="w-full desk:w-auto">Add table</x-button>
        </form>
    </section>
@endsection
