@props(['value', 'label'])
<div {{ $attributes->merge(['class' => 'rounded-card border border-line bg-card px-3.5 py-3 desk:px-5 desk:py-4']) }}>
    <b class="block font-serif text-[28px] leading-tight desk:text-[32px]">{{ $value }}</b>
    <span class="text-[13px] text-muted">{{ $label }}</span>
</div>
