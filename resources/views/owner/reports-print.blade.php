<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Summary report ({{ $report['from']->toDateString() }} to {{ $report['to']->toDateString() }}) | Savannah Grill</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white p-6 font-sans text-ink antialiased print:p-0">
    @php($curr = $report['current'])

    <div class="mx-auto max-w-3xl">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand">Savannah Grill — Summary Report</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $report['from']->format('j M Y') }} to {{ $report['to']->format('j M Y') }} ({{ $report['days'] }} {{ $report['days'] === 1 ? 'day' : 'days' }}, Africa/Nairobi)
                </p>
            </div>
            <div class="flex gap-2 print:hidden">
                <x-button variant="secondary" :href="route('owner.reports', ['from' => $report['from']->toDateString(), 'to' => $report['to']->toDateString()])" class="w-auto">Back</x-button>
                <button type="button" onclick="window.print()" class="inline-flex min-h-11 cursor-pointer items-center rounded-field border border-brand bg-brand px-4 py-2 text-sm font-semibold text-white">Print / Save as PDF</button>
            </div>
        </div>

        <table class="w-full border-collapse text-left text-sm">
            <thead class="bg-table-head text-xs font-semibold text-muted">
                <tr>
                    <th class="border border-line px-3 py-2">Metric</th>
                    <th class="border border-line px-3 py-2 text-right">Value</th>
                </tr>
            </thead>
            <tbody>
                <tr><td class="border border-line px-3 py-2">Total bookings</td><td class="border border-line px-3 py-2 text-right font-semibold">{{ $curr['total_bookings'] }}</td></tr>
                <tr><td class="border border-line px-3 py-2">Total guests</td><td class="border border-line px-3 py-2 text-right font-semibold">{{ $curr['total_guests'] }}</td></tr>
                <tr><td class="border border-line px-3 py-2">Average party size</td><td class="border border-line px-3 py-2 text-right font-semibold">{{ number_format($curr['avg_party_size'], 1) }}</td></tr>
                <tr><td class="border border-line px-3 py-2">No-show rate</td><td class="border border-line px-3 py-2 text-right font-semibold">{{ number_format($curr['no_show_rate'], 1) }}% ({{ $curr['no_show_count'] }})</td></tr>
                <tr><td class="border border-line px-3 py-2">Cancellation rate</td><td class="border border-line px-3 py-2 text-right font-semibold">{{ number_format($curr['cancellation_rate'], 1) }}% ({{ $curr['cancelled_count'] }})</td></tr>
                <tr><td class="border border-line px-3 py-2">Online vs staff share</td><td class="border border-line px-3 py-2 text-right font-semibold">{{ number_format($curr['online_share'], 1) }}% online ({{ $curr['online_count'] }}) / {{ number_format($curr['staff_share'], 1) }}% staff ({{ $curr['staff_count'] }})</td></tr>
                <tr><td class="border border-line px-3 py-2">Deposits paid vs due</td><td class="border border-line px-3 py-2 text-right font-semibold">{{ $curr['deposits_paid'] }} paid / {{ $curr['deposits_due'] }} due</td></tr>
                <tr><td class="border border-line px-3 py-2">Average days booked ahead</td><td class="border border-line px-3 py-2 text-right font-semibold">{{ number_format($curr['avg_days_ahead'], 1) }}</td></tr>
            </tbody>
        </table>

        <h2 class="mt-6 font-serif text-xl font-bold text-ink">Status split</h2>
        <table class="mt-2 w-full border-collapse text-left text-sm">
            <thead class="bg-table-head text-xs font-semibold text-muted">
                <tr>
                    <th class="border border-line px-3 py-2">Status</th>
                    <th class="border border-line px-3 py-2 text-right">Count</th>
                    <th class="border border-line px-3 py-2 text-right">Share</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['status_split'] as $item)
                    <tr>
                        <td class="border border-line px-3 py-2">{{ $item['label'] }}</td>
                        <td class="border border-line px-3 py-2 text-right">{{ $item['count'] }}</td>
                        <td class="border border-line px-3 py-2 text-right">{{ number_format($item['share'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>
</html>
