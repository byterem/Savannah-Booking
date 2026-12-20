@props(['variant' => 'primary', 'href' => null, 'type' => 'submit'])
@php
    $base = 'inline-flex min-h-12 cursor-pointer items-center justify-center whitespace-nowrap rounded-field border px-4 py-3 text-center text-base font-semibold transition-all duration-150 ease-out active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/50 focus-visible:ring-offset-2 focus-visible:ring-offset-cream disabled:cursor-wait disabled:opacity-60';
    $variants = [
        'primary' => 'border-brand bg-brand text-white hover:bg-brand/90 hover:shadow-sm',
        'secondary' => 'border-line bg-card text-ink hover:border-field hover:bg-cream',
    ];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base.' '.$variants[$variant]]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $base.' '.$variants[$variant]]) }}>{{ $slot }}</button>
@endif
