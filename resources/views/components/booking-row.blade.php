@props(['booking', 'day', 'includeDate' => false])
@php
    $canConfirm = $booking->status === 'pending';
    $canCancel = in_array($booking->status, ['pending', 'confirmed'], true);
    $canDeposit = $booking->deposit_required && ! $booking->deposit_paid && auth()->user()->isOwner();
@endphp
<div class="mb-3.5 grid grid-cols-[auto_1fr_auto] gap-x-2 gap-y-1.5 rounded-card border border-line bg-card p-4 [grid-template-areas:'time_name_status''party_party_tables''phone_phone_phone''actions_actions_actions'] desk:mb-0 desk:grid-cols-[100px_1fr_150px_110px_130px_240px] desk:items-center desk:gap-x-3 desk:gap-y-1 desk:rounded-none desk:border-t-0 desk:px-[18px] desk:py-3.5 desk:last:rounded-b-card desk:[grid-template-areas:'time_name_party_tables_status_actions''phone_name_party_tables_status_actions']">
    <span class="[grid-area:time] text-[17px] font-bold">{{ $booking->starts_at->format('g:i A') }}</span>
    <span class="[grid-area:name] text-[17px] font-bold"><span class="font-normal text-muted desk:hidden">· </span>{{ $booking->name }}</span>
    <span class="[grid-area:status] justify-self-end desk:justify-self-start">
        <x-badge :status="$booking->status" />
    </span>
    <span class="[grid-area:party] text-[15px] text-muted">
        {{ $booking->party_size }} people
        @if ($booking->deposit_required)
            · <span class="{{ $booking->deposit_paid ? 'font-semibold text-brand' : 'text-warn-ink' }}">{{ $booking->deposit_paid ? 'deposit paid' : 'deposit due' }}</span>
        @endif
    </span>
    <span class="[grid-area:tables] justify-self-end text-sm text-muted desk:justify-self-start">{{ $booking->tables->pluck('name')->implode(' + ') }}</span>
    <span class="[grid-area:phone] text-[15px] text-muted desk:text-[13px]">{{ $booking->phone }}</span>

    <div class="[grid-area:actions] mt-2 flex flex-wrap gap-2 empty:hidden desk:mt-0">
        @if ($canConfirm)
            <form method="POST" action="{{ route('owner.bookings.confirm', $booking) }}" class="flex flex-1 desk:flex-none">
                @csrf
                @if ($includeDate)<input type="hidden" name="date" value="{{ $day->toDateString() }}">@endif
                <x-button class="w-full">Confirm</x-button>
            </form>
        @endif
        @if ($canCancel)
            <form method="POST" action="{{ route('owner.bookings.cancel', $booking) }}" class="flex flex-1 desk:flex-none">
                @csrf
                @if ($includeDate)<input type="hidden" name="date" value="{{ $day->toDateString() }}">@endif
                <x-button variant="secondary" class="w-full">{{ $canConfirm ? 'Decline' : 'Cancel' }}</x-button>
            </form>
        @endif
        @if ($canDeposit)
            <form method="POST" action="{{ route('owner.bookings.deposit', $booking) }}" class="flex flex-1 desk:flex-none">
                @csrf
                @if ($includeDate)<input type="hidden" name="date" value="{{ $day->toDateString() }}">@endif
                <x-button variant="secondary" class="w-full">Mark deposit paid</x-button>
            </form>
        @endif
    </div>
</div>
