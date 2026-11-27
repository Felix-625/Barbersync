@props(['variant' => 'light'])

@php
    $heights = [22, 46, 31, 58, 18, 39, 25, 55, 35, 68, 28, 48, 19, 62, 30, 45, 24, 57, 36, 51, 21, 65, 33, 43, 27, 60, 38, 49];
    $barClass = $variant === 'dark' ? 'bg-ink' : 'bg-ivory';
@endphp

<div {{ $attributes->merge(['class' => 'flex h-[72px] items-end gap-[5px]']) }} aria-hidden="true">
    @foreach ($heights as $height)
        <span class="w-[7px] rounded-t-[1px] {{ $barClass }}" style="height: {{ $height }}px"></span>
    @endforeach
</div>
