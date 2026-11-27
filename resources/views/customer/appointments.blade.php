<x-layouts.customer
    title="MY APPOINTMENTS"
    subtitle="Upcoming and past visits. Free cancellation up to {{ $cancelCutoffHours }} hours before your slot."
>
    <x-slot name="actions">
        <x-btn :href="route('booking.create')" size="sm">Book another</x-btn>
    </x-slot>

    @if ($upcoming->isEmpty() && $past->isEmpty())
        <div class="card p-8 lg:p-12">
            <div class="mx-auto max-w-md text-center">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-ivory">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="3" />
                        <path stroke-linecap="round" d="M8 3v4M16 3v4M3 10h18" />
                    </svg>
                </span>

                <h2 class="mt-6 font-display text-4xl leading-none">NO APPOINTMENTS YET</h2>
                <p class="mt-4 text-xs leading-6 text-muted">
                    Pick a service, a chair and a time. Your confirmed and past visits will appear here with their status.
                </p>

                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <x-btn :href="route('booking.create')" variant="primary">Book an appointment</x-btn>
                    <x-btn :href="route('services.index')" variant="secondary">View services</x-btn>
                </div>
            </div>
        </div>
    @else
        <section>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="label">Upcoming</p>
                    <h2 class="mt-2 font-display text-4xl leading-none">ON THE BOOK</h2>
                </div>
                <p class="text-[11px] leading-5 text-muted">{{ $upcoming->count() }} {{ \Illuminate\Support\Str::plural('visit', $upcoming->count()) }} ahead</p>
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($upcoming as $appointment)
                    @php
                        $total = $appointment->services->sum(fn ($service) => (float) $service->pivot->price);
                    @endphp

                    <article class="card p-5 lg:p-6">
                        <div class="grid gap-5 sm:grid-cols-[88px_1fr_auto] sm:items-center">
                            <div class="flex items-center gap-4 sm:block">
                                <div class="grid h-20 w-20 shrink-0 place-items-center rounded-2xl bg-ivory text-center">
                                    <div>
                                        <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-ink/50">{{ $appointment->appointment_date->format('M') }}</p>
                                        <p class="font-display text-4xl leading-none">{{ $appointment->appointment_date->format('j') }}</p>
                                        <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-ink/50">{{ $appointment->appointment_date->format('D') }}</p>
                                    </div>
                                </div>
                                <div class="sm:hidden">
                                    <p class="text-xs font-semibold">{{ \App\Support\Time::display($appointment->start_time) }}–{{ \App\Support\Time::display($appointment->end_time) }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">with {{ $appointment->barber?->user?->name ?? 'your barber' }}</p>
                                </div>
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-display text-2xl leading-none">{{ $appointment->serviceNames() }}</h3>
                                    <x-badge :status="$appointment->status" />
                                </div>
                                <p class="mt-2 hidden text-xs text-muted sm:block">
                                    {{ \App\Support\Time::display($appointment->start_time) }}–{{ \App\Support\Time::display($appointment->end_time) }}
                                    · with {{ $appointment->barber?->user?->name ?? 'your barber' }}
                                </p>
                                @if ($appointment->notes)
                                    <p class="mt-2 max-w-xl text-[11px] leading-5 text-muted">“{{ $appointment->notes }}”</p>
                                @endif
                                <p class="mt-2 text-[10px] uppercase tracking-[0.1em] text-muted">
                                    {{ $appointment->source->label() }} booking · {{ \App\Support\Money::format($total) }}
                                </p>
                            </div>

                            <div class="flex flex-col items-start gap-2 sm:items-end">
                                @if ($cancellable[$appointment->id] ?? false)
                                    <form
                                        method="POST"
                                        action="{{ route('customer.appointments.cancel', $appointment) }}"
                                        onsubmit="return confirm('Cancel this appointment?')"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <x-btn type="submit" variant="secondary" size="sm">Cancel appointment</x-btn>
                                    </form>
                                    <p class="text-[10px] uppercase tracking-[0.1em] text-muted">Free cancellation</p>
                                @else
                                    <p class="text-[10px] uppercase tracking-[0.1em] text-muted">Cancellation closed</p>
                                    <p class="text-[10px] leading-4 text-muted">Call the shop if you need help.</p>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="card px-6 py-10 text-center">
                        <p class="font-display text-3xl leading-none">NO UPCOMING VISITS</p>
                        <p class="mt-2 text-xs text-muted">The chair is free whenever you are ready.</p>
                        <x-btn :href="route('booking.create')" variant="secondary" size="sm" class="mt-4">Book a slot</x-btn>
                    </div>
                @endforelse
            </div>
        </section>

        @if ($past->isNotEmpty())
            <section class="mt-8">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="label">History</p>
                        <h2 class="mt-2 font-display text-4xl leading-none">PAST VISITS</h2>
                    </div>
                    <p class="text-[11px] leading-5 text-muted">{{ $past->count() }} {{ \Illuminate\Support\Str::plural('visit', $past->count()) }} on record</p>
                </div>

                <div class="card mt-5 overflow-x-auto p-5 lg:p-6">
                    <table class="w-full min-w-[680px] border-separate border-spacing-0 text-left">
                        <thead>
                            <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                                <th class="py-3 pr-4 font-semibold">When</th>
                                <th class="px-4 py-3 font-semibold">Services</th>
                                <th class="px-4 py-3 font-semibold">Barber</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="py-3 pl-4 text-right font-semibold">Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($past as $appointment)
                                <tr class="border-t border-line align-middle text-sm">
                                    <td class="whitespace-nowrap py-4 pr-4">
                                        <p class="font-semibold">{{ $appointment->appointment_date->format('M j, Y') }}</p>
                                        <p class="mt-0.5 text-[11px] text-muted">{{ \App\Support\Time::display($appointment->start_time) }}</p>
                                    </td>
                                    <td class="max-w-[260px] px-4 py-4 text-xs leading-5 text-muted">{{ $appointment->serviceNames() }}</td>
                                    <td class="px-4 py-4 text-xs text-muted">{{ $appointment->barber?->user?->name ?? 'Unknown' }}</td>
                                    <td class="px-4 py-4"><x-badge :status="$appointment->status" /></td>
                                    <td class="whitespace-nowrap py-4 pl-4 text-right">
                                        @if ($appointment->payment)
                                            <p class="font-semibold">{{ \App\Support\Money::format($appointment->payment->amount) }}</p>
                                            <p class="mt-0.5 text-[10px] uppercase tracking-[0.1em] text-muted">{{ $appointment->payment->receipt_no }}</p>
                                        @else
                                            <span class="text-xs text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @endif
</x-layouts.customer>
