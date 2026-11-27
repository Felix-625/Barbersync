<x-layouts.customer
    title="SERVICES"
    subtitle="One shop, {{ $services->count() }} ways to leave sharper. Pick a service and we will handle the chair."
>
    @if ($services->isEmpty())
        <div class="card p-10 text-center lg:p-16">
            <p class="font-display text-5xl leading-none">NO SERVICES YET</p>
            <p class="mx-auto mt-4 max-w-md text-xs leading-6 text-muted">
                The menu is being updated. Please check back shortly or walk in and speak to the desk.
            </p>
            <x-btn :href="route('home')" variant="primary" class="mt-6">Back home</x-btn>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($services as $service)
                <article class="card flex min-h-[260px] flex-col p-6 transition hover:-translate-y-0.5">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="max-w-[230px] font-display text-4xl leading-[0.92]">{{ $service->name }}</h2>
                        <span class="shrink-0 rounded-full border border-line px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.1em] text-muted">
                            {{ $service->duration_minutes }} min
                        </span>
                    </div>

                    <p class="mt-4 text-xs leading-6 text-muted">
                        {{ $service->description ?: 'Ask the desk for the full details of this service.' }}
                    </p>

                    <div class="mt-auto flex items-end justify-between gap-4 pt-7">
                        <p class="font-display text-4xl leading-none">{{ \App\Support\Money::format($service->price) }}</p>
                        <x-btn :href="route('booking.create', ['service' => $service->id])" variant="primary" size="sm">Book</x-btn>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <div class="mt-8 flex flex-col items-start justify-between gap-6 rounded-2xl bg-ink p-7 text-white sm:flex-row sm:items-center lg:p-9">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/45">Not sure which one?</p>
            <h2 class="mt-3 font-display text-4xl text-white">ASK FOR THE USUAL.</h2>
            <p class="mt-3 max-w-xl text-xs leading-6 text-white/55">
                Choose “Any barber” when you book and we will assign the first available chair.
                Free cancellation up to {{ $cancelCutoffHours }} hours before your slot.
            </p>
        </div>
        <x-btn :href="route('booking.create')" variant="ivory" class="shrink-0">Book an appointment</x-btn>
    </div>
</x-layouts.customer>
