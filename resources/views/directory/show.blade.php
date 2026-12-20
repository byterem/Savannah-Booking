<x-layouts.guest
    :title="$restaurant->name"
    :description="$restaurant->about ?: ('Book a table at '.$restaurant->name.' in '.$restaurant->area.', Nairobi.')"
    :og-image="$restaurant->coverUrl()"
>
    <header class="border-b border-line bg-cream">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-page py-4 desk:px-8">
            <a href="{{ route('home') }}" class="font-serif text-2xl font-bold text-brand">Savannah</a>
            <a href="{{ route('home') }}" class="text-sm font-semibold text-muted hover:text-brand">All restaurants</a>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl px-page py-6 desk:px-8 desk:py-10">
        @php($isOpen = $restaurant->isOpenToday())

        <div class="grid grid-cols-1 gap-6 desk:grid-cols-[minmax(0,1fr)_320px] desk:items-start">
            <div class="space-y-6">
                <div class="overflow-hidden rounded-card border border-line bg-card">
                    <div class="relative aspect-[16/9] w-full bg-brand-pale">
                        @if ($restaurant->coverUrl())
                            <img src="{{ $restaurant->coverUrl() }}" alt="{{ $restaurant->name }}" loading="lazy" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-soft to-brand-pale text-brand">
                                <span class="font-serif text-4xl font-bold">{{ \Illuminate\Support\Str::of($restaurant->name)->explode(' ')->take(2)->map(fn ($w) => \Illuminate\Support\Str::substr($w, 0, 1))->implode('') }}</span>
                            </div>
                        @endif
                        <span class="absolute right-4 top-4 rounded-pill px-3 py-1 text-xs font-semibold {{ $isOpen ? 'bg-brand text-white' : 'bg-card/95 text-muted' }}">
                            {{ $isOpen ? 'Open now' : 'Closed' }}
                        </span>
                    </div>

                    <div class="p-5 desk:p-6">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h1 class="font-serif text-3xl font-bold leading-tight text-ink desk:text-4xl">{{ $restaurant->name }}</h1>
                            <span class="text-base font-semibold text-brand">{{ $restaurant->priceLabel() }}</span>
                        </div>
                        <p class="mt-1.5 text-[15px] text-muted">{{ $restaurant->cuisine }} · {{ $restaurant->area }}</p>
                        @if ($restaurant->address)
                            <p class="mt-1 text-sm text-muted">{{ $restaurant->address }}</p>
                        @endif
                        @if ($restaurant->about)
                            <p class="mt-4 text-[15px] leading-relaxed text-ink">{{ $restaurant->about }}</p>
                        @endif

                        <div class="mt-6">
                            <x-button :href="route('restaurants.book', $restaurant->slug)" class="w-full desk:w-auto">Book a table</x-button>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="rounded-card border border-line bg-card p-5">
                <h2 class="font-serif text-xl font-bold text-ink">Opening hours</h2>
                <ul class="mt-3 divide-y divide-line text-sm">
                    @foreach ($dayOrder as $day)
                        @php($hour = $hoursByDay->get($day))
                        <li class="flex items-center justify-between gap-2 py-2">
                            <span class="font-semibold text-ink">{{ $dayLabels[$day] }}</span>
                            <span class="text-muted">
                                @if ($hour && $hour->isOpen())
                                    {{ $hour->opens }} – {{ $hour->closes }}
                                @else
                                    Closed
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 text-xs text-muted">Tables are held for {{ config('restaurant.hold_minutes') }} minutes. Groups of {{ config('restaurant.deposit_from') }} or more require a KES {{ number_format(config('restaurant.deposit_amount')) }} deposit.</p>
            </aside>
        </div>
    </main>
</x-layouts.guest>
