<x-layouts.guest
    :title="'Your booking at '.$restaurant->name"
    :description="'Booking details for '.$restaurant->name.'.'"
>
    <main class="mx-auto flex min-h-screen w-full max-w-lg flex-col justify-center px-page py-8 desk:py-12">
        <a href="{{ route('restaurants.show', $restaurant->slug) }}" class="text-center font-serif text-2xl font-bold text-brand">{{ $restaurant->name }}</a>

        <div class="mt-6 rounded-card border border-line bg-card p-6 desk:p-8">
            @if (session('status'))
                <div class="mb-4 rounded-xl bg-brand-soft px-3.5 py-3 text-[15px] text-brand">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-xl bg-warn-bg px-3.5 py-3 text-[15px] text-warn-ink">{{ session('error') }}</div>
            @endif

            @if ($booking->status === 'cancelled')
                <h1 class="text-center font-serif text-3xl font-bold text-ink">Booking cancelled</h1>
            @elseif ($booking->status === 'no_show')
                <h1 class="text-center font-serif text-3xl font-bold text-ink">Booking closed</h1>
            @elseif (in_array($booking->status, ['confirmed', 'seated', 'completed'], true))
                <div class="check-circle mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-white">
                        <path class="check-path" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h1 class="mt-4 text-center font-serif text-3xl font-bold text-ink">You're booked!</h1>
            @else
                <h1 class="text-center font-serif text-3xl font-bold text-ink">Request received</h1>
                <p class="mt-2 text-center text-muted">The owner will confirm your booking soon.</p>
            @endif

            <div class="mt-6 space-y-2 rounded-field border border-line bg-cream p-4">
                <p><strong>{{ $booking->starts_at->format('l j F, H:i') }}</strong></p>
                <p class="text-[15px]">{{ $booking->party_size }} people, under the name {{ $booking->name }}</p>
                @if ($booking->deposit_required)
                    <p class="text-[15px] text-warn-ink">Deposit of KES {{ number_format($cfg['deposit_amount']) }} is needed. We will contact you to arrange it.</p>
                @endif
            </div>

            @if ($booking->status === 'cancelled')
                <p class="mt-5 rounded-xl bg-neutral-bg px-3.5 py-3 text-[15px] text-muted">This booking is cancelled.</p>
            @elseif ($canCancel)
                <form method="POST" action="{{ route('restaurants.booking.cancel', ['slug' => $restaurant->slug, 'token' => $token]) }}" class="mt-5">
                    @csrf
                    <x-button variant="secondary" class="w-full">Cancel booking</x-button>
                </form>
                <p class="mt-4 text-sm text-muted">Save this page. You can use it to cancel later.</p>
            @else
                <p class="mt-5 rounded-xl bg-warn-bg px-3.5 py-3 text-[15px] text-warn-ink">Please call us to change this booking.</p>
            @endif
        </div>
    </main>
</x-layouts.guest>
