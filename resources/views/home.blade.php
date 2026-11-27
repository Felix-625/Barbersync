<x-layouts.customer>
    <div class="grid gap-4 lg:grid-cols-[1.55fr_1fr]">
        <section class="card flex flex-col justify-between p-7 sm:p-10 lg:p-12">
            <div>
                <p class="label">BarberSync · Est. today</p>
                <h1 class="mt-5 font-display text-[clamp(3.25rem,8vw,6.5rem)] leading-[0.82] tracking-[-0.01em]">
                    FRESH CUTS.<br>
                    <span class="text-muted">ZERO WAIT.</span>
                </h1>
                <p class="mt-6 max-w-md text-sm leading-7 text-muted">
                    Real-time availability, clear pricing, and a chair that is ready when you are. Book online in under a minute or walk in and take the next slot.
                </p>
            </div>

            <div class="mt-9 flex flex-wrap items-center gap-3">
                <x-btn :href="route('booking.create')" variant="primary">Book an appointment</x-btn>
                <x-btn :href="route('services.index')" variant="secondary">View services</x-btn>
            </div>
        </section>

        <aside class="flex min-h-[320px] flex-col justify-between rounded-2xl bg-ink p-7 text-white lg:p-9">
            <div class="flex items-start justify-between gap-4">
                <x-logo variant="light" />
                <span class="rounded-full border border-white/25 px-3 py-1 text-[10px] uppercase tracking-[0.14em] text-white/60">
                    {{ $isOpenNow ? 'Open today' : 'Closed now' }}
                </span>
            </div>

            <div class="my-8 h-px bg-white/15"></div>

            <dl class="space-y-4 text-xs">
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="uppercase tracking-[0.14em] text-white/40">Hours</dt>
                    <dd class="font-semibold">{{ $openTime }} — {{ $closeTime }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="uppercase tracking-[0.14em] text-white/40">Walk-ins</dt>
                    <dd class="font-semibold">Welcome</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="uppercase tracking-[0.14em] text-white/40">Cancellation</dt>
                    <dd class="font-semibold">{{ $cancelCutoffHours }} hours free</dd>
                </div>
            </dl>

            <p class="mt-8 text-[11px] leading-5 text-white/35">
                Three chairs. Four hands. One standard.
            </p>
        </aside>
    </div>

    @auth
        <section class="card mt-4 p-6 lg:p-8">
            @if ($nextAppointment)
                <div class="grid gap-5 sm:grid-cols-[auto_1fr_auto] sm:items-center">
                    <div class="grid h-20 w-20 place-items-center rounded-2xl bg-ivory text-center">
                        <div>
                            <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-ink/50">{{ $nextAppointment->appointment_date->format('M') }}</p>
                            <p class="font-display text-4xl leading-none">{{ $nextAppointment->appointment_date->format('j') }}</p>
                            <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-ink/50">{{ $nextAppointment->appointment_date->format('D') }}</p>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <p class="label">Next appointment</p>
                        <h2 class="mt-2 font-display text-4xl leading-none">{{ $nextAppointment->serviceNames() }}</h2>
                        <p class="mt-2 text-xs text-muted">
                            {{ \App\Support\Time::display($nextAppointment->start_time) }}–{{ \App\Support\Time::display($nextAppointment->end_time) }}
                            · with {{ $nextAppointment->barber?->user?->name ?? 'your barber' }}
                        </p>
                        <div class="mt-3"><x-badge :status="$nextAppointment->status" /></div>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:flex-col sm:items-end">
                        <x-btn :href="route('customer.appointments.index')" variant="primary" size="sm">My appointments</x-btn>
                        <x-btn :href="route('booking.create')" variant="ghost" size="sm">Book another</x-btn>
                    </div>
                </div>
            @else
                <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="label">Next appointment</p>
                        <h2 class="mt-2 font-display text-4xl leading-none">NOTHING BOOKED YET</h2>
                        <p class="mt-3 max-w-lg text-xs leading-6 text-muted">
                            Welcome back, {{ str(auth()->user()->name)->before(' ') }}. Pick a service and we will hold the chair for you.
                        </p>
                    </div>
                    <x-btn :href="route('booking.create')" variant="primary" class="shrink-0">Book now</x-btn>
                </div>
            @endif
        </section>
    @else
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['01', 'Pick a service', 'A menu of honest prices and no surprise add-ons.'],
                ['02', 'Choose a chair', 'Any available barber or the one you always ask for.'],
                ['03', 'Show up sharp', 'Your slot is held the moment you confirm online.'],
            ] as [$number, $title, $copy])
                <div class="card p-6">
                    <p class="font-display text-3xl leading-none text-muted">{{ $number }}</p>
                    <p class="mt-4 text-xs font-semibold">{{ $title }}</p>
                    <p class="mt-2 text-[11px] leading-5 text-muted">{{ $copy }}</p>
                </div>
            @endforeach
        </div>
    @endauth

    <section class="mt-10">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="label">The menu</p>
                <h2 class="mt-2 font-display text-5xl leading-none">CUTS, SHAVES &amp; COLOR</h2>
            </div>
            <a href="{{ route('services.index') }}" class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink underline-offset-4 hover:underline">See all services</a>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($services->take(3) as $service)
                <article class="card flex flex-col p-6">
                    <div class="flex items-start justify-between gap-4">
                        <h3 class="font-display text-3xl leading-[0.95]">{{ $service->name }}</h3>
                        <span class="shrink-0 rounded-full border border-line px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.1em] text-muted">{{ $service->duration_minutes }} min</span>
                    </div>
                    <p class="mt-3 text-xs leading-6 text-muted">{{ $service->description ?: 'Ask the desk for the full details.' }}</p>
                    <p class="mt-auto pt-6 font-display text-3xl leading-none">{{ \App\Support\Money::format($service->price) }}</p>
                </article>
            @empty
                <div class="card p-6 md:col-span-2 xl:col-span-3">
                    <p class="font-display text-3xl leading-none">THE MENU IS BEING UPDATED</p>
                    <p class="mt-2 text-xs text-muted">Please check back shortly or walk in and speak to the desk.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-layouts.customer>
