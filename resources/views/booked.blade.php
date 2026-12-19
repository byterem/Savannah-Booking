<x-layouts.guest title="Your booking">
    <main class="mx-auto w-full max-w-md px-page py-6 desk:py-10">
        <span class="font-serif text-2xl font-bold text-brand">Savannah Grill</span>

        <div class="mt-8 rounded-card border border-line bg-card p-5 desk:mt-12">
            @if ($booking->status === 'confirmed')
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-white">
                        <path d="M5 13l4 4L19 7" />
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

            <p class="mt-5 text-sm text-muted">Save this page. You can use it to cancel later.</p>
        </div>
    </main>
</x-layouts.guest>
