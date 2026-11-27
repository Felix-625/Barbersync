@props([
    'name' => '',
    'size' => 'md',
])

@php
    $words = preg_split('/\s+/', trim((string) $name)) ?: [];
    $initials = collect($words)
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    if ($initials === '') {
        $initials = '?';
    }

    $sizes = [
        'xs' => 'h-7 w-7 text-[10px]',
        'sm' => 'h-8 w-8 text-[11px]',
        'md' => 'h-10 w-10 text-xs',
        'lg' => 'h-14 w-14 text-base',
        'xl' => 'h-20 w-20 text-xl',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-grid shrink-0 place-items-center rounded-full bg-ivory font-semibold uppercase tracking-[0.04em] text-ink '.($sizes[$size] ?? $sizes['md'])]) }}>
    {{ $initials }}
</span>
