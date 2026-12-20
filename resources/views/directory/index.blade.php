<x-layouts.guest
    title="Restaurants in Nairobi"
    description="Browse published restaurants in Nairobi, filter by cuisine or area, and book a table in under a minute."
>
    <header class="border-b border-line bg-cream">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-page py-4 desk:px-8">
            <a href="{{ route('home') }}" class="font-serif text-2xl font-bold text-brand">Savannah</a>
            <a href="{{ route('login') }}" class="text-sm font-semibold text-muted hover:text-brand">Staff login</a>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl px-page py-8 desk:px-8 desk:py-10">
        <div class="mb-6">
            <h1 class="font-serif text-3xl font-bold leading-tight text-ink desk:text-4xl">Discover &amp; book a table</h1>
            <p class="mt-2 max-w-2xl text-[15px] text-muted">Browse Nairobi restaurants, check opening hours, and reserve your table online in under a minute.</p>
        </div>

        <livewire:restaurant-directory />
    </main>
</x-layouts.guest>
