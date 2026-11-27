@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'border border-ink bg-ink text-white hover:bg-neutral-800 focus-visible:ring-ink/30',
        'secondary' => 'border border-ink bg-transparent text-ink hover:bg-ink hover:text-white focus-visible:ring-ink/30',
        'ivory' => 'border border-ivory bg-ivory text-ink hover:bg-[#d8d4c3] focus-visible:ring-ink/20',
        'ghost' => 'border border-transparent bg-transparent text-ink hover:bg-black/5 focus-visible:ring-ink/20',
    ];

    $sizes = [
        'sm' => 'px-4 py-2 text-[10px]',
        'md' => 'px-6 py-3 text-[11px]',
        'lg' => 'px-7 py-3.5 text-xs',
    ];

    $classes = 'pill inline-flex cursor-pointer items-center justify-center gap-2 font-semibold tracking-[0.1em] transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
