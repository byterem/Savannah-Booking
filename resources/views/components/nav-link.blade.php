@props(['href', 'active' => false, 'variant' => 'bottom'])
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';
    $classes = $variant === 'side'
        ? 'rounded-[10px] px-3.5 py-3 text-base font-semibold transition-colors '.$focus.' focus-visible:ring-white focus-visible:ring-offset-brand '.($active ? 'bg-white/15 text-white' : 'text-brand-pale hover:bg-white/10')
        : 'flex-1 rounded-xl border px-2 py-3.5 text-center text-base font-semibold transition-colors '.$focus.' focus-visible:ring-brand/50 focus-visible:ring-offset-cream '.($active ? 'border-brand bg-brand text-white' : 'border-line bg-card text-ink hover:bg-cream');
@endphp
<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
