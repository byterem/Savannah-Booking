@if ($bookings->isEmpty())
    <div class="empty">No bookings for this day.</div>
@else
    <div class="list-head">
        <span>Time</span>
        <span>Guest</span>
        <span>Party</span>
        <span>Table</span>
        <span>Status</span>
        <span>Action</span>
    </div>

    @foreach ($bookings as $booking)
        <div class="booking">
            <span class="b-time">{{ $booking->starts_at->format('g:i A') }}</span>
            <span class="b-name">{{ $booking->name }}</span>
            <span class="b-party">
                {{ $booking->party_size }} people
                @if ($booking->deposit_required)
                    · <span class="{{ $booking->deposit_paid ? 'deposit-paid' : 'deposit-due' }}">{{ $booking->deposit_paid ? 'deposit paid' : 'deposit due' }}</span>
                @endif
            </span>
            <span class="b-tables">{{ $booking->tables->pluck('name')->implode(' + ') }}</span>
            <span class="b-status">
                @if ($booking->status === 'confirmed')
                    <span class="badge confirmed">Confirmed</span>
                @elseif ($booking->status === 'pending')
                    <span class="badge pending">Needs approval</span>
                @else
                    <span class="badge cancelled">Cancelled</span>
                @endif
            </span>
            <span class="b-phone">{{ $booking->phone }}</span>

            <div class="b-actions">
                @if ($booking->status === 'pending')
                    <form method="POST" action="{{ route('owner.bookings.confirm', $booking) }}">
                        @csrf
                        @if ($includeDate)<input type="hidden" name="date" value="{{ $day->toDateString() }}">@endif
                        <button type="submit" class="btn btn-primary">Confirm</button>
                    </form>
                    <form method="POST" action="{{ route('owner.bookings.cancel', $booking) }}">
                        @csrf
                        @if ($includeDate)<input type="hidden" name="date" value="{{ $day->toDateString() }}">@endif
                        <button type="submit" class="btn">Decline</button>
                    </form>
                @elseif ($booking->status === 'confirmed')
                    <form method="POST" action="{{ route('owner.bookings.cancel', $booking) }}">
                        @csrf
                        @if ($includeDate)<input type="hidden" name="date" value="{{ $day->toDateString() }}">@endif
                        <button type="submit" class="btn">Cancel</button>
                    </form>
                @endif

                @if ($booking->deposit_required && ! $booking->deposit_paid && auth()->user()->isOwner())
                    <form method="POST" action="{{ route('owner.bookings.deposit', $booking) }}">
                        @csrf
                        @if ($includeDate)<input type="hidden" name="date" value="{{ $day->toDateString() }}">@endif
                        <button type="submit" class="btn">Mark deposit paid</button>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
@endif
