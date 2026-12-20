@extends('layouts.owner')

@section('title', 'Settings')

@section('content')
    <h1 class="mb-5 mt-2 font-serif text-[34px] font-bold leading-tight desk:mb-6 desk:text-[38px]">Settings</h1>

    <div class="grid grid-cols-1 gap-6 desk:grid-cols-2 desk:items-start">
        <section class="rounded-card border border-line bg-card p-4 desk:p-5">
            <h2 class="font-serif text-2xl font-bold text-ink">Opening hours</h2>
            <p class="mt-1 text-sm text-muted">The last booking time still ends before closing, allowing 90 minutes at the table.</p>

            <form method="POST" action="{{ route('owner.settings.hours.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div class="overflow-x-auto rounded-field border border-line">
                    <table class="w-full min-w-[300px] border-collapse text-left text-sm">
                        <thead class="bg-table-head text-xs font-semibold text-muted">
                            <tr>
                                <th class="px-3 py-2.5">Day</th>
                                <th class="px-2 py-2.5">Opens</th>
                                <th class="px-2 py-2.5">Closes</th>
                                <th class="px-3 py-2.5 text-center">Closed</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($dayOrder as $day)
                                @php($hour = $hours[$day] ?? null)
                                <tr class="bg-card">
                                    <td class="whitespace-nowrap px-3 py-2 font-semibold text-ink">
                                        {{ \App\Models\OpeningHour::label($day) }}
                                    </td>
                                    <td class="px-2 py-2">
                                        <input id="opens-{{ $day }}" type="time" name="hours[{{ $day }}][opens]" value="{{ old('hours.'.$day.'.opens', $hour->opens ?? '') }}"
                                            class="block min-h-10 w-[106px] rounded-field border border-field bg-card px-2 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                                        @error('hours.'.$day.'.opens')
                                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="px-2 py-2">
                                        <input id="closes-{{ $day }}" type="time" name="hours[{{ $day }}][closes]" value="{{ old('hours.'.$day.'.closes', $hour->closes ?? '') }}"
                                            class="block min-h-10 w-[106px] rounded-field border border-field bg-card px-2 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                                        @error('hours.'.$day.'.closes')
                                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <label class="inline-flex min-h-10 min-w-10 cursor-pointer items-center justify-center">
                                            <span class="sr-only">Closed {{ \App\Models\OpeningHour::label($day) }}</span>
                                            <input type="hidden" name="hours[{{ $day }}][closed]" value="0">
                                            <input type="checkbox" name="hours[{{ $day }}][closed]" value="1" class="h-5 w-5 accent-brand" @checked(old("hours.$day.closed", $hour->is_closed ?? false))>
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-button class="w-full desk:w-auto">Save hours</x-button>
            </form>
        </section>

        <section class="rounded-card border border-line bg-card p-4 desk:p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <div>
                    <h2 class="font-serif text-2xl font-bold text-ink">Tables</h2>
                    <p class="mt-1 text-sm text-muted">A table with future bookings cannot be removed.</p>
                </div>
                <span class="rounded-pill bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">
                    {{ $tables->count() }} {{ $tables->count() === 1 ? 'table' : 'tables' }} · {{ $tables->sum('seats') }} seats
                </span>
            </div>

            @if ($errors->hasAny(['name', 'seats']))
                <div class="mt-4 rounded-xl bg-warn-bg px-3.5 py-3 text-[15px] text-warn-ink">
                    {{ $errors->first('name') ?: $errors->first('seats') }}
                </div>
            @endif

            <div class="mt-4 divide-y divide-line rounded-field border border-line">
                @foreach ($tables as $table)
                    <div class="flex flex-wrap items-center gap-2 p-3">
                        <form method="POST" action="{{ route('owner.settings.tables.update', $table) }}" class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                            @csrf
                            @method('PUT')
                            <label for="name-{{ $table->id }}" class="sr-only">Table name</label>
                            <input id="name-{{ $table->id }}" name="name" value="{{ $table->name }}" maxlength="40" required
                                class="min-h-10 min-w-[110px] flex-1 rounded-field border border-field bg-card px-2.5 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                            <label for="seats-{{ $table->id }}" class="sr-only">Seats</label>
                            <input id="seats-{{ $table->id }}" type="number" name="seats" value="{{ $table->seats }}" min="1" max="40" required
                                class="min-h-10 w-16 rounded-field border border-field bg-card px-2 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                            <x-button variant="secondary" class="min-h-10 w-auto px-3 py-1.5 text-xs">Save</x-button>
                        </form>
                        <form method="POST" action="{{ route('owner.settings.tables.destroy', $table) }}">
                            @csrf
                            @method('DELETE')
                            <x-button variant="secondary" class="min-h-10 w-auto px-3 py-1.5 text-xs">Remove</x-button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 border-t border-line pt-5">
                <h3 class="text-base font-semibold text-ink">Add a table</h3>
                <form method="POST" action="{{ route('owner.settings.tables.store') }}" class="mt-3 flex flex-wrap items-end gap-3">
                    @csrf
                    <x-field label="Table name" for="new-name" class="min-w-[140px] flex-1">
                        <x-input id="new-name" name="name" value="{{ old('name') }}" maxlength="40" placeholder="Table 13" required />
                    </x-field>
                    <x-field label="Seats" for="new-seats" class="w-24">
                        <x-input id="new-seats" type="number" name="seats" value="{{ old('seats', 2) }}" min="1" max="40" required />
                    </x-field>
                    <x-button class="w-full desk:w-auto">Add table</x-button>
                </form>
            </div>
        </section>
    </div>
@endsection
