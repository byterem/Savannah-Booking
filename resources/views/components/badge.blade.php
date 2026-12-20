@props(['status'])
@php
    $badges = [
        'confirmed' => ['Confirmed', 'bg-brand-soft text-brand'],
        'pending' => ['Needs approval', 'bg-warn-bg text-warn-ink'],
        'seated' => ['Seated', 'bg-brand text-white'],
        'completed' => ['Completed', 'bg-neutral-bg text-ink'],
        'no_show' => ['No-show', 'bg-danger/10 text-danger'],
        'cancelled' => ['Cancelled', 'bg-neutral-bg text-muted'],
    ];
    [$label, $tone] = $badges[$status] ?? $badges['cancelled'];
@endphp
<span class="inline-block whitespace-nowrap rounded-pill px-2.5 py-1 text-[13px] font-semibold {{ $tone }}">{{ $label }}</span>
