@extends('layouts.owner')

@section('title', 'Reports')

@section('content')
    @php
        $curr = $report['current'];
        $changes = $report['changes'];
        $formatDelta = function (?float $delta): string {
            if ($delta === null) {
                return 'New (no prior data)';
            }
            if ($delta > 0) {
                return '+'.number_format($delta, 1).'% vs prior';
            }
            if ($delta < 0) {
                return number_format($delta, 1).'% vs prior';
            }

            return '0.0% vs prior';
        };
        $deltaClass = function (?float $delta): string {
            if ($delta === null || $delta > 0) {
                return 'text-brand';
            }
            if ($delta < 0) {
                return 'text-warn-ink';
            }

            return 'text-muted';
        };
        $heatClass = [
            0 => 'bg-cream text-muted/60',
            1 => 'bg-brand-pale text-ink',
            2 => 'bg-brand-light text-ink',
            3 => 'bg-brand/60 text-white',
            4 => 'bg-brand text-white',
        ];
    @endphp

    <div class="mb-5 mt-2 flex flex-wrap items-end justify-between gap-3 desk:mb-6">
        <div>
            <h1 class="font-serif text-[34px] font-bold leading-tight desk:text-[38px]">Reports</h1>
            <p class="mt-1 text-sm text-muted">
                {{ $report['from']->format('j M Y') }} to {{ $report['to']->format('j M Y') }} ({{ $report['days'] }} {{ $report['days'] === 1 ? 'day' : 'days' }}, Africa/Nairobi)
            </p>
        </div>
        <x-button variant="secondary" :href="route('owner.reports.print', ['from' => $report['from']->toDateString(), 'to' => $report['to']->toDateString()])" class="w-full desk:w-auto">
            Print / Save as PDF
        </x-button>
    </div>

    {{-- Date range & quick buttons --}}
    <section class="mb-6 rounded-card border border-line bg-card p-4 desk:p-5">
        <div class="flex flex-wrap gap-2">
            @foreach ($presets as $preset)
                @php($isActivePreset = $report['from']->toDateString() === $preset['from'] && $report['to']->toDateString() === $preset['to'])
                <a href="{{ route('owner.reports', ['from' => $preset['from'], 'to' => $preset['to']]) }}"
                    class="inline-flex min-h-9 items-center rounded-pill border px-3 py-1 text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/50 {{ $isActivePreset ? 'border-brand bg-brand-soft text-brand' : 'border-line bg-cream/60 text-ink hover:border-brand/40' }}">
                    {{ $preset['label'] }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('owner.reports') }}" class="mt-4 flex flex-wrap items-end gap-3">
            <x-field label="From" for="from" :error="$errors->first('from')">
                <x-input id="from" type="date" name="from" value="{{ $report['from']->toDateString() }}" class="w-44 min-w-0" />
            </x-field>
            <x-field label="To" for="to" :error="$errors->first('to')">
                <x-input id="to" type="date" name="to" value="{{ $report['to']->toDateString() }}" class="w-44 min-w-0" />
            </x-field>
            <x-button class="w-auto px-6">Show</x-button>
        </form>
    </section>

    @if (! $report['has_data'])
        <div class="rounded-card border border-line bg-card px-5 py-10 text-center">
            <p class="font-serif text-xl font-bold text-ink">No bookings in this date range</p>
            <p class="mt-1 text-sm text-muted">Try a wider date range or pick one of the quick buttons above.</p>
        </div>
    @else
        {{-- Key numbers --}}
        <section aria-label="Key numbers" class="anim-stagger mb-6 grid grid-cols-2 gap-3 desk:grid-cols-4 desk:gap-4">
            <div class="anim-card interactive-card rounded-card border border-line bg-card p-4">
                <span class="block text-xs text-muted">Total bookings</span>
                <b class="mt-1 block font-serif text-2xl desk:text-3xl">{{ number_format($curr['total_bookings']) }}</b>
                <span class="mt-1 block text-xs {{ $deltaClass($changes['total_bookings']) }}">{{ $formatDelta($changes['total_bookings']) }}</span>
            </div>
            <div class="rounded-card border border-line bg-card p-4">
                <span class="block text-xs text-muted">Total guests</span>
                <b class="mt-1 block font-serif text-2xl desk:text-3xl">{{ number_format($curr['total_guests']) }}</b>
                <span class="mt-1 block text-xs {{ $deltaClass($changes['total_guests']) }}">{{ $formatDelta($changes['total_guests']) }}</span>
            </div>
            <div class="rounded-card border border-line bg-card p-4">
                <span class="block text-xs text-muted">Average party size</span>
                <b class="mt-1 block font-serif text-2xl desk:text-3xl">{{ number_format($curr['avg_party_size'], 1) }}</b>
                <span class="mt-1 block text-xs {{ $deltaClass($changes['avg_party_size']) }}">{{ $formatDelta($changes['avg_party_size']) }}</span>
            </div>
            <div class="rounded-card border border-line bg-card p-4">
                <span class="block text-xs text-muted">Average days booked ahead</span>
                <b class="mt-1 block font-serif text-2xl desk:text-3xl">{{ number_format($curr['avg_days_ahead'], 1) }}</b>
                <span class="mt-1 block text-xs {{ $deltaClass($changes['avg_days_ahead']) }}">{{ $formatDelta($changes['avg_days_ahead']) }}</span>
            </div>
            <div class="rounded-card border border-line bg-card p-4">
                <span class="block text-xs text-muted">No-show rate</span>
                <b class="mt-1 block font-serif text-2xl desk:text-3xl">{{ number_format($curr['no_show_rate'], 1) }}%</b>
                <span class="mt-1 block text-xs text-muted">{{ $curr['no_show_count'] }} {{ $curr['no_show_count'] === 1 ? 'booking' : 'bookings' }}</span>
                <span class="block text-xs {{ $deltaClass($changes['no_show_rate']) }}">{{ $formatDelta($changes['no_show_rate']) }}</span>
            </div>
            <div class="rounded-card border border-line bg-card p-4">
                <span class="block text-xs text-muted">Cancellation rate</span>
                <b class="mt-1 block font-serif text-2xl desk:text-3xl">{{ number_format($curr['cancellation_rate'], 1) }}%</b>
                <span class="mt-1 block text-xs text-muted">{{ $curr['cancelled_count'] }} {{ $curr['cancelled_count'] === 1 ? 'booking' : 'bookings' }}</span>
                <span class="block text-xs {{ $deltaClass($changes['cancellation_rate']) }}">{{ $formatDelta($changes['cancellation_rate']) }}</span>
            </div>
            <div class="rounded-card border border-line bg-card p-4">
                <span class="block text-xs text-muted">Online vs staff share</span>
                <b class="mt-1 block font-serif text-2xl desk:text-3xl">{{ number_format($curr['online_share'], 0) }}% / {{ number_format($curr['staff_share'], 0) }}%</b>
                <span class="mt-1 block text-xs text-muted">{{ $curr['online_count'] }} online · {{ $curr['staff_count'] }} staff</span>
                <span class="block text-xs {{ $deltaClass($changes['online_share']) }}">{{ $formatDelta($changes['online_share']) }}</span>
            </div>
            <div class="rounded-card border border-line bg-card p-4">
                <span class="block text-xs text-muted">Deposits paid vs due</span>
                <b class="mt-1 block font-serif text-2xl desk:text-3xl">{{ $curr['deposits_paid'] }} / {{ $curr['deposits_due'] }}</b>
                <span class="mt-1 block text-xs {{ $deltaClass($changes['deposits_paid']) }}">{{ $formatDelta($changes['deposits_paid']) }}</span>
            </div>
        </section>

        {{-- Two-column charts grid --}}
        <div class="grid grid-cols-1 gap-6 desk:grid-cols-2">
            {{-- Bookings per day --}}
            @php($maxPerDay = max(1, collect($report['per_day'])->max('count')))
            <section class="rounded-card border border-line bg-card p-4 desk:p-5">
                <h2 class="font-serif text-xl font-bold text-ink">Bookings per day</h2>
                <div class="mt-4 flex h-40 items-end gap-1 overflow-x-auto pb-2" role="img" aria-label="Bar chart of bookings per day">
                    @foreach ($report['per_day'] as $item)
                        @php($pct = $item['count'] > 0 ? max(8, round(($item['count'] / $maxPerDay) * 100)) : 2)
                        <div class="flex min-w-[14px] flex-1 flex-col items-center justify-end gap-1">
                            <div class="anim-bar-y w-full rounded-t transition-opacity hover:opacity-80 {{ $item['count'] > 0 ? 'bg-brand' : 'bg-line' }}" style="height: {{ $pct }}%" title="{{ $item['label'] }}: {{ $item['count'] }}"></div>
                        </div>
                    @endforeach
                </div>
                <details class="mt-3 text-sm">
                    <summary class="cursor-pointer font-semibold text-brand">Show daily table</summary>
                    <table class="mt-2 w-full border-collapse text-left text-xs">
                        <thead class="bg-table-head text-muted">
                            <tr><th class="px-2 py-1.5">Date</th><th class="px-2 py-1.5 text-right">Bookings</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($report['per_day'] as $item)
                                <tr><td class="px-2 py-1">{{ $item['label'] }}</td><td class="px-2 py-1 text-right">{{ $item['count'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            </section>

            {{-- Status split --}}
            <section class="rounded-card border border-line bg-card p-4 desk:p-5">
                <h2 class="font-serif text-xl font-bold text-ink">Status split</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($report['status_split'] as $item)
                        <li>
                            <div class="flex justify-between text-sm">
                                <span class="font-semibold text-ink">{{ $item['label'] }}</span>
                                <span class="text-muted">{{ $item['count'] }} ({{ number_format($item['share'], 1) }}%)</span>
                            </div>
                            <div class="mt-1 h-2.5 w-full overflow-hidden rounded-pill bg-cream">
                                <div class="anim-bar h-full rounded-pill bg-brand" style="width: {{ $item['share'] }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Bookings by weekday --}}
            @php($maxWeekday = max(1, collect($report['by_weekday'])->max('count')))
            <section class="rounded-card border border-line bg-card p-4 desk:p-5">
                <h2 class="font-serif text-xl font-bold text-ink">Bookings by weekday</h2>
                <ul class="mt-4 space-y-2.5">
                    @foreach ($report['by_weekday'] as $item)
                        @php($pct = $item['count'] > 0 ? max(4, round(($item['count'] / $maxWeekday) * 100)) : 0)
                        <li class="grid grid-cols-[44px_minmax(0,1fr)_36px] items-center gap-2 text-sm">
                            <span class="font-semibold text-ink">{{ $item['label'] }}</span>
                            <div class="h-3 overflow-hidden rounded-pill bg-cream">
                                <div class="anim-bar h-full rounded-pill bg-brand" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="text-right text-muted">{{ $item['count'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Bookings by hour --}}
            @php($maxHour = max(1, collect($report['by_hour'])->max('count')))
            <section class="rounded-card border border-line bg-card p-4 desk:p-5">
                <h2 class="font-serif text-xl font-bold text-ink">Bookings by hour</h2>
                <ul class="mt-4 space-y-2">
                    @foreach ($report['by_hour'] as $item)
                        @php($pct = $item['count'] > 0 ? max(4, round(($item['count'] / $maxHour) * 100)) : 0)
                        <li class="grid grid-cols-[52px_minmax(0,1fr)_36px] items-center gap-2 text-sm">
                            <span class="font-semibold text-ink">{{ $item['label'] }}</span>
                            <div class="h-2.5 overflow-hidden rounded-pill bg-cream">
                                <div class="anim-bar h-full rounded-pill bg-brand" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="text-right text-muted">{{ $item['count'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- Busy-times heat map --}}
        <section class="mt-6 rounded-card border border-line bg-card p-4 desk:p-5">
            <h2 class="font-serif text-xl font-bold text-ink">Busy times</h2>
            <p class="mt-1 text-sm text-muted">Weekday by hour. Darker means more bookings.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[540px] border-separate border-spacing-1 text-center text-xs">
                    <thead>
                        <tr>
                            <th class="px-1 py-1 text-left font-semibold text-muted">Day</th>
                            @foreach ($report['hours'] as $hour)
                                <th class="px-1 py-1 font-semibold text-muted">{{ sprintf('%02d', $hour) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['heatmap']['rows'] as $row)
                            <tr>
                                <th class="px-1 py-1 text-left font-semibold text-ink">{{ $row['label'] }}</th>
                                @foreach ($row['cells'] as $cell)
                                    <td class="heat-cell rounded px-1.5 py-2 font-medium {{ $heatClass[$cell['level']] }}" title="{{ $row['label'] }} {{ sprintf('%02d:00', $cell['hour']) }}: {{ $cell['count'] }} bookings">
                                        {{ $cell['count'] > 0 ? $cell['count'] : '·' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- SMS sent per day --}}
    <section class="mt-6 rounded-card border border-line bg-card p-4 desk:p-5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <h2 class="font-serif text-xl font-bold text-ink">SMS sent per day</h2>
            <span class="text-sm text-muted">{{ number_format($report['sms_total']) }} sent</span>
        </div>
        <p class="mt-1 text-sm text-muted">Only messages sent successfully are counted. Skipped and failed messages are not counted.</p>
        @if ($report['sms_total'] > 0)
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[280px] border-collapse text-left text-sm">
                    <thead class="bg-table-head text-muted">
                        <tr><th class="px-2 py-1.5">Date</th><th class="px-2 py-1.5 text-right">SMS sent</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($report['sms_per_day'] as $item)
                            <tr>
                                <td class="px-2 py-1">{{ $item['date'] }}</td>
                                <td class="px-2 py-1 text-right">{{ $item['count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mt-3 text-sm text-muted">No SMS sent in this period.</p>
        @endif
    </section>

    {{-- CSV Export --}}
    <section class="mt-6 rounded-card border border-line bg-card p-4 desk:p-5">
        <h2 class="font-serif text-xl font-bold text-ink">Download bookings CSV</h2>
        <p class="mt-1 text-sm text-muted">Includes date, time, party size, status, source, deposit status, tables, and created date.</p>

        <form method="GET" action="{{ route('owner.reports.export') }}" class="mt-4 space-y-4">
            <input type="hidden" name="from" value="{{ $report['from']->toDateString() }}">
            <input type="hidden" name="to" value="{{ $report['to']->toDateString() }}">

            <label for="include_personal" class="flex cursor-pointer items-start gap-3 text-[15px] text-ink">
                <input id="include_personal" type="checkbox" name="include_personal" value="1" class="mt-0.5 h-5 w-5 shrink-0 accent-brand">
                <span>Include guest name and phone <span class="block text-xs text-muted">Off by default for privacy. When ticked, only the export event (your user ID and date range) is logged.</span></span>
            </label>

            <x-button class="w-full desk:w-auto">Download CSV</x-button>
        </form>
    </section>
@endsection
