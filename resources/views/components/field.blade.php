@props(['label', 'for', 'error' => null, 'hint' => null])
<div {{ $attributes }}>
    <label for="{{ $for }}" class="block text-[15px] font-semibold text-ink">{{ $label }}</label>
    <div class="mt-1.5">{{ $slot }}</div>
    @if ($hint)
        <p class="mt-1.5 text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="mt-1.5 text-sm text-danger">{{ $error }}</p>
    @endif
</div>
