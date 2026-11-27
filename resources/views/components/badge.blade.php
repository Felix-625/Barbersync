@props(['status' => 'pending'])

@php
    $key = $status instanceof \BackedEnum ? $status->value : $status;

    $styles = [
        'pending' => 'border border-paper bg-paper text-muted',
        'confirmed' => 'border border-ink bg-white text-ink',
        'in_progress' => 'border border-ink/25 bg-ivory text-ink',
        'completed' => 'border border-ink bg-ink text-white',
        'cancelled' => 'border border-line bg-transparent text-muted line-through',
        'no_show' => 'border border-line bg-transparent text-muted line-through',
        'active' => 'border border-ink bg-ivory text-ink',
        'inactive' => 'border border-line bg-transparent text-muted',
    ];

    $label = $status instanceof \App\Enums\AppointmentStatus
        ? $status->label()
        : ucwords(str_replace('_', ' ', $key));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-3 py-1 text-[10px] font-semibold tracking-[0.06em] '.($styles[$key] ?? $styles['pending'])]) }}>
    {{ $slot->isEmpty() ? $label : $slot }}
</span>
