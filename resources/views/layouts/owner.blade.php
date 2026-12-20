<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Owner') | Savannah Grill</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-ink antialiased">
@php
    $user = auth()->user();
    $role = $user->isPlatformAdmin() ? 'Platform Admin' : ($user->isOwner() ? 'Owner' : 'Receptionist');
    $brandName = $user->isPlatformAdmin() ? 'Savannah Admin' : ($user->restaurant?->name ?? 'Savannah');
@endphp

<div class="flex min-h-screen">
    <aside class="sticky top-0 hidden h-screen w-[230px] shrink-0 flex-col bg-brand p-6 text-white desk:flex">
        <div class="font-serif text-2xl font-bold leading-tight">
            {{ $brandName }}
            <span class="mt-1 block font-sans text-sm font-normal text-brand-light">{{ $role }}</span>
        </div>
        <nav class="mt-8 flex flex-col gap-1.5">
            @if ($user->isPlatformAdmin())
                <x-nav-link variant="side" :href="route('admin.restaurants.index')" :active="$active === 'admin-restaurants'">Restaurants</x-nav-link>
            @else
                <x-nav-link variant="side" :href="route('owner.today')" :active="$active === 'today'">Today</x-nav-link>
                <x-nav-link variant="side" :href="route('owner.calendar')" :active="$active === 'calendar'">Calendar</x-nav-link>
                @if ($user->isOwner())
                    <x-nav-link variant="side" :href="route('owner.reports')" :active="$active === 'reports'">Reports</x-nav-link>
                    <x-nav-link variant="side" :href="route('owner.settings')" :active="$active === 'settings'">Settings</x-nav-link>
                @endif
            @endif
            <x-nav-link variant="side" :href="route('password.edit')" :active="$active === 'password'">Password</x-nav-link>
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="mt-auto">
            @csrf
            <button type="submit" class="min-h-11 w-full cursor-pointer rounded-field border border-white/35 px-3.5 py-2.5 text-[15px] text-white transition-colors hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand">Log out</button>
        </form>
    </aside>

    <div class="mx-auto w-full min-w-0 max-w-[720px] px-page pb-28 desk:mx-auto desk:max-w-[1440px] desk:px-8 desk:pt-8 desk:pb-10">
        <header class="flex items-center justify-between py-5 pb-2 desk:hidden">
            <span class="font-serif text-2xl font-bold text-brand">{{ $brandName }}</span>
            <span class="flex items-center gap-3 text-[15px] text-muted">
                {{ $role }}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 cursor-pointer rounded-field px-1 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/50">Log out</button>
                </form>
            </span>
        </header>

        <main class="anim-page">
            @if (session('success'))
                <div class="anim-row mb-4 rounded-xl bg-brand-soft px-3.5 py-3 text-[15px] text-brand">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="anim-row mb-4 rounded-xl bg-warn-bg px-3.5 py-3 text-[15px] text-warn-ink">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<div id="toast-region" class="pointer-events-none fixed inset-x-0 top-4 z-50 flex justify-center px-4" aria-live="polite" aria-atomic="true"></div>

<nav class="fixed inset-x-0 bottom-0 flex gap-2 bg-cream px-4 pb-4 pt-3 desk:hidden">
    <x-nav-link :href="route('owner.today')" :active="$active === 'today'">Today</x-nav-link>
    <x-nav-link :href="route('owner.calendar')" :active="$active === 'calendar'">Calendar</x-nav-link>
    @if (auth()->user()->isOwner())
        <x-nav-link :href="route('owner.reports')" :active="$active === 'reports'">Reports</x-nav-link>
        <x-nav-link :href="route('owner.settings')" :active="$active === 'settings'">Settings</x-nav-link>
    @endif
</nav>
</body>
</html>
