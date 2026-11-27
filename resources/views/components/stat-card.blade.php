@props([
    'label' => null,
    'value' => null,
    'meta' => null,
    'dark' => false,
])

<div {{ $attributes->merge(['class' => 'flex min-h-[172px] flex-col rounded-2xl p-6 '.($dark ? 'bg-ink text-white' : 'bg-white text-ink')]) }}>
    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] {{ $dark ? 'text-white/60' : 'text-muted' }}">
        {{ $label }}
    </p>

    <div class="mt-6 flex-1 font-display text-[46px] leading-[0.85] tracking-[-0.01em]">
        {{ $value ?? $slot }}
    </div>

    @if ($meta)
        <p class="mt-5 text-[11px] leading-4 {{ $dark ? 'text-white/65' : 'text-muted' }}">
            {{ $meta }}
        </p>
    @endif
</div>
