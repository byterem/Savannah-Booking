<div>
    {{-- Search & filters --}}
    <div class="mb-6 rounded-card border border-line bg-card p-4 desk:p-5">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 desk:grid-cols-[minmax(0,1fr)_200px_200px_auto] desk:items-end">
            <x-field label="Search restaurants" for="dir-search">
                <x-input id="dir-search" type="search" wire:model.live.debounce.250ms="search" placeholder="Search by name…" />
            </x-field>

            <x-field label="Cuisine" for="dir-cuisine">
                <select id="dir-cuisine" wire:model.live="cuisine" class="block min-h-12 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                    <option value="">All cuisines</option>
                    @foreach ($cuisines as $item)
                        <option value="{{ $item }}">{{ $item }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field label="Area" for="dir-area">
                <select id="dir-area" wire:model.live="area" class="block min-h-12 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                    <option value="">All areas</option>
                    @foreach ($areas as $item)
                        <option value="{{ $item }}">{{ $item }}</option>
                    @endforeach
                </select>
            </x-field>

            @if ($search !== '' || $cuisine !== '' || $area !== '')
                <button type="button" wire:click="clearFilters" class="min-h-12 cursor-pointer rounded-field border border-line bg-cream px-4 text-sm font-semibold text-ink transition-colors hover:border-field">
                    Clear
                </button>
            @endif
        </div>
    </div>

    @if ($restaurants->isEmpty())
        <div class="rounded-card border border-line bg-card px-5 py-12 text-center">
            <p class="font-serif text-xl font-bold text-ink">No restaurants found</p>
            <p class="mt-1 text-sm text-muted">Try clearing your search or choosing a different cuisine or area.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 desk:grid-cols-3">
            @foreach ($restaurants as $restaurant)
                @php($isOpen = $restaurant->isOpenToday())
                <a href="{{ route('restaurants.show', $restaurant->slug) }}"
                    class="interactive-card group flex flex-col overflow-hidden rounded-card border border-line bg-card focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/50">
                    <div class="relative aspect-[16/10] w-full overflow-hidden bg-brand-pale">
                        @if ($restaurant->coverUrl())
                            <img src="{{ $restaurant->coverUrl() }}" alt="{{ $restaurant->name }}" loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                        @else
                            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-soft to-brand-pale text-brand">
                                <span class="font-serif text-2xl font-bold">{{ \Illuminate\Support\Str::of($restaurant->name)->explode(' ')->take(2)->map(fn ($w) => \Illuminate\Support\Str::substr($w, 0, 1))->implode('') }}</span>
                            </div>
                        @endif
                        <span class="absolute right-3 top-3 rounded-pill px-2.5 py-1 text-xs font-semibold {{ $isOpen ? 'bg-brand text-white' : 'bg-card/95 text-muted' }}">
                            {{ $isOpen ? 'Open now' : 'Closed' }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-serif text-xl font-bold leading-snug text-ink group-hover:text-brand">{{ $restaurant->name }}</h2>
                            <span class="shrink-0 text-sm font-semibold text-brand" aria-label="Price range {{ $restaurant->price_range }} out of 4">{{ $restaurant->priceLabel() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-muted">{{ $restaurant->cuisine }} · {{ $restaurant->area }}</p>
                        @if ($restaurant->about)
                            <p class="mt-2 line-clamp-2 text-sm text-ink/80">{{ $restaurant->about }}</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $restaurants->links() }}
        </div>
    @endif
</div>
