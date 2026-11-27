@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'mb-5 rounded-xl border border-line bg-ivory px-4 py-3 text-xs leading-5 text-ink']) }}>
        {{ $status }}
    </div>
@endif
