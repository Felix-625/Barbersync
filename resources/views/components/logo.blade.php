@props(['variant' => 'dark'])

@php
    $isLight = $variant === 'light';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full font-display text-[22px] leading-none {{ $isLight ? 'bg-ivory text-ink' : 'bg-ink text-white' }}">
        B
    </span>
    <span class="font-display text-[23px] leading-none tracking-[0.055em] {{ $isLight ? 'text-white' : 'text-ink' }}">
        BARBERSYNC
    </span>
</span>
