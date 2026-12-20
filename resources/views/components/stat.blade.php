@props(['value', 'label'])
<div {{ $attributes->merge(['class' => 'anim-card interactive-card rounded-card border border-line bg-card px-3 py-2.5 desk:px-4 desk:py-3']) }}>
    <b class="block font-serif text-[24px] leading-tight desk:text-[26px]">{{ $value }}</b>
    <span class="text-[12px] text-muted">{{ $label }}</span>
</div>
