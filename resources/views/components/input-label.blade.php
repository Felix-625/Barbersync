@props(['value'])

<label {{ $attributes->merge(['class' => 'label mb-2 block']) }}>
    {{ $value ?? $slot }}
</label>
