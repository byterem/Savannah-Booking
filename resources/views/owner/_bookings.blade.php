@if ($bookings->isEmpty())
    <div class="rounded-card border border-line bg-card px-4 py-6 text-center text-muted">No bookings for this day.</div>
@else
    <div class="hidden gap-3 rounded-t-card border border-b-0 border-line bg-table-head px-[18px] py-3 text-[13px] font-semibold text-muted desk:grid desk:grid-cols-[100px_1fr_150px_110px_130px_240px]">
        <span>Time</span>
        <span>Guest</span>
        <span>Party</span>
        <span>Table</span>
        <span>Status</span>
        <span>Action</span>
    </div>

    @foreach ($bookings as $booking)
        <x-booking-row :booking="$booking" :day="$day" :include-date="$includeDate" />
    @endforeach
@endif
