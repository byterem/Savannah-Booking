@extends('layouts.owner')

@section('title', 'Restaurants')

@section('content')
    <div class="mb-5 mt-2 flex flex-wrap items-center justify-between gap-3 desk:mb-6">
        <div>
            <h1 class="font-serif text-[34px] font-bold leading-tight desk:text-[38px]">Restaurants</h1>
            <p class="mt-1 text-sm text-muted">Manage restaurants on the directory, publish or hide them, and set up owner logins.</p>
        </div>
        <x-button :href="route('admin.restaurants.create')" class="w-full desk:w-auto">Add restaurant</x-button>
    </div>

    @if ($restaurants->isEmpty())
        <div class="rounded-card border border-line bg-card px-5 py-10 text-center text-muted">
            No restaurants yet. Add the first one above.
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 desk:grid-cols-2">
            @foreach ($restaurants as $restaurant)
                <div class="flex flex-col justify-between gap-4 rounded-card border border-line bg-card p-5">
                    <div class="flex items-start gap-4">
                        <div class="h-16 w-20 shrink-0 overflow-hidden rounded-field bg-brand-pale">
                            @if ($restaurant->coverUrl())
                                <img src="{{ $restaurant->coverUrl() }}" alt="{{ $restaurant->name }}" loading="lazy" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-xs font-bold text-brand">No photo</div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-serif text-xl font-bold text-ink">{{ $restaurant->name }}</h2>
                                <span class="rounded-pill px-2.5 py-0.5 text-xs font-semibold {{ $restaurant->is_published ? 'bg-brand-soft text-brand' : 'bg-neutral-bg text-muted' }}">
                                    {{ $restaurant->is_published ? 'Published' : 'Hidden' }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-sm text-muted">{{ $restaurant->cuisine }} · {{ $restaurant->area }} · {{ $restaurant->priceLabel() }}</p>
                            <p class="mt-1 text-xs text-muted">/r/{{ $restaurant->slug }} · {{ $restaurant->bookings_count }} bookings · {{ $restaurant->users_count }} staff</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 border-t border-line pt-3">
                        <x-button variant="secondary" :href="route('admin.restaurants.edit', $restaurant)" class="min-h-10 w-auto px-4 py-2 text-sm">Edit</x-button>
                        <form method="POST" action="{{ route('admin.restaurants.toggle-publish', $restaurant) }}">
                            @csrf
                            <x-button variant="secondary" class="min-h-10 w-auto px-4 py-2 text-sm">
                                {{ $restaurant->is_published ? 'Hide' : 'Publish' }}
                            </x-button>
                        </form>
                        @if ($restaurant->is_published)
                            <a href="{{ route('restaurants.show', $restaurant->slug) }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center px-2 text-sm font-semibold text-brand underline">View page</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
