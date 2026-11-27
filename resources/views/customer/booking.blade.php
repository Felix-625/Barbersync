@php
    $user = auth()->user();
    $firstService = $services->first();
    $firstDay = collect($config['days'])->firstWhere('date', $config['date']) ?? ($config['days'][0] ?? null);
@endphp

<x-layouts.customer
    title="BOOK AN APPOINTMENT"
    subtitle="Four quick steps. Only open time slots are shown, so no double bookings."
>
    @if ($services->isEmpty())
        <div class="card p-10 text-center lg:p-16">
            <p class="font-display text-5xl leading-none">THE MENU IS EMPTY</p>
            <p class="mx-auto mt-4 max-w-md text-xs leading-6 text-muted">
                No services are open for booking right now. Please check back shortly or walk in and speak to the desk.
            </p>
            <div class="mt-7 flex flex-wrap justify-center gap-3">
                <x-btn :href="route('home')" variant="primary">Back home</x-btn>
                <x-btn :href="route('services.index')" variant="secondary">View services</x-btn>
            </div>
        </div>
    @else
        <form
            method="POST"
            action="{{ route('booking.store') }}"
            class="grid gap-4 xl:grid-cols-[1.55fr_1fr]"
            x-data="bookingWizard(@js($config))"
            @submit="if (! canSubmit) $event.preventDefault()"
        >
            @csrf

            <input type="hidden" name="service_id" :value="serviceId">
            <input type="hidden" name="barber_id" :value="barberId ?? ''">
            <input type="hidden" name="appointment_date" :value="date">
            <input type="hidden" name="start_time" :value="startTime">

            <div class="space-y-3">
                <x-form-errors />

                <section class="card p-6 lg:p-8">
                    <div class="flex items-center gap-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ivory font-display text-xl leading-none">1</span>
                        <h2 class="font-display text-3xl leading-none">CHOOSE A SERVICE</h2>
                    </div>

                    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($services as $service)
                            <button
                                type="button"
                                @click="chooseService({{ $service->id }})"
                                :class="serviceId === {{ $service->id }} ? 'border-ink bg-ink text-white' : 'border-line bg-white text-ink hover:border-ink/40'"
                                class="flex h-full flex-col rounded-xl border p-4 text-left transition"
                            >
                                <span class="font-display text-2xl leading-[0.95]">{{ $service->name }}</span>
                                <span class="mt-2 text-[10px] uppercase tracking-[0.12em] opacity-60">{{ $service->duration_minutes }} min</span>
                                <span class="mt-auto pt-5 font-display text-2xl leading-none">{{ \App\Support\Money::format($service->price) }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>

                <section class="card p-6 lg:p-8">
                    <div class="flex items-center gap-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ivory font-display text-xl leading-none">2</span>
                        <h2 class="font-display text-3xl leading-none">CHOOSE YOUR BARBER</h2>
                    </div>

                    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <button
                            type="button"
                            @click="chooseBarber(null)"
                            :class="barberId === null ? 'border-ink bg-ink text-white' : 'border-line bg-white text-ink hover:border-ink/40'"
                            class="flex items-center gap-3 rounded-xl border p-4 text-left transition"
                        >
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ivory font-display text-sm leading-none text-ink">ANY</span>
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold">Any barber</span>
                                <span class="mt-0.5 block text-[10px] uppercase tracking-[0.08em] opacity-60">First available</span>
                            </span>
                        </button>

                        @foreach ($barbers as $barber)
                            <button
                                type="button"
                                @click="chooseBarber({{ $barber->id }})"
                                :class="barberId === {{ $barber->id }} ? 'border-ink bg-ink text-white' : 'border-line bg-white text-ink hover:border-ink/40'"
                                class="flex items-center gap-3 rounded-xl border p-4 text-left transition"
                            >
                                <x-avatar :name="$barber->user->name" />
                                <span class="min-w-0">
                                    <span class="block truncate text-xs font-semibold">{{ $barber->user->name }}</span>
                                    <span class="mt-0.5 block truncate text-[10px] uppercase tracking-[0.08em] opacity-60">{{ $barber->specialty ?: 'Barber' }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </section>

                <section class="card p-6 lg:p-8">
                    <div class="flex items-center gap-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ivory font-display text-xl leading-none">3</span>
                        <h2 class="font-display text-3xl leading-none">PICK A DATE</h2>
                    </div>

                    <div class="mt-6 flex items-center justify-between gap-4">
                        <p class="text-xs font-semibold" x-text="weekLabel">{{ $firstDay['month_year'] ?? '' }}</p>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="weekIndex = Math.max(0, weekIndex - 1)"
                                :disabled="weekIndex === 0"
                                class="grid h-9 w-9 place-items-center rounded-full border border-line text-ink transition hover:border-ink/40 disabled:cursor-not-allowed disabled:opacity-30"
                                aria-label="Previous week"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7" /></svg>
                            </button>
                            <button
                                type="button"
                                @click="weekIndex = Math.min(maxWeek, weekIndex + 1)"
                                :disabled="weekIndex >= maxWeek"
                                class="grid h-9 w-9 place-items-center rounded-full border border-line text-ink transition hover:border-ink/40 disabled:cursor-not-allowed disabled:opacity-30"
                                aria-label="Next week"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-7 gap-1.5 sm:gap-2" x-cloak>
                        @foreach ($config['days'] as $index => $day)
                            <button
                                type="button"
                                x-show="weekIndex === {{ intdiv($index, 7) }}"
                                @click="chooseDate('{{ $day['date'] }}')"
                                :disabled="{{ $day['open'] ? 'false' : 'true' }}"
                                :class="date === '{{ $day['date'] }}' ? 'border-ink bg-ink text-white' : ({{ $day['open'] ? 'true' : 'false' }} ? 'border-line bg-white hover:border-ink/40' : 'border-line bg-paper text-muted/40 cursor-not-allowed')"
                                class="flex flex-col items-center rounded-xl border px-1 py-3 transition"
                            >
                                <span class="text-[9px] uppercase tracking-[0.08em] opacity-60 sm:text-[10px]">{{ $day['weekday'] }}</span>
                                <span class="mt-1 font-display text-xl leading-none sm:text-2xl">{{ $day['day'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <p class="mt-3 text-[11px] leading-5 text-muted">Closed days are greyed out. Booking opens {{ \App\Services\AvailabilityService::HORIZON_DAYS }} days ahead.</p>
                </section>

                <section class="card p-6 lg:p-8">
                    <div class="flex items-center gap-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ivory font-display text-xl leading-none">4</span>
                        <h2 class="font-display text-3xl leading-none">SELECT A TIME SLOT</h2>
                    </div>

                    <div x-cloak>
                        <div x-show="loading" class="mt-6 rounded-xl border border-line bg-paper px-4 py-6 text-center text-xs text-muted">
                            Loading open times…
                        </div>

                        <div x-show="!loading && error" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-4 text-xs text-red-700" x-text="error"></div>

                        <div x-show="!loading && !error && slots.length === 0" class="mt-6 rounded-xl border border-dashed border-line px-4 py-8 text-center">
                            <p class="font-display text-2xl leading-none">NO SLOTS THIS DAY</p>
                            <p class="mt-2 text-xs text-muted">Try another date, or switch to any barber.</p>
                        </div>

                        <div x-show="!loading && !error && slots.length > 0" class="mt-6 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                            <template x-for="slot in slots" :key="slot.start">
                                <button
                                    type="button"
                                    @click="chooseSlot(slot)"
                                    :disabled="!slot.available"
                                    :class="startTime === slot.start ? 'border-ink bg-ink text-white' : (slot.available ? 'border-line bg-white hover:border-ink/40' : 'border-line bg-paper text-muted/50 line-through cursor-not-allowed')"
                                    class="rounded-xl border px-2 py-3 text-[11px] font-semibold transition"
                                    x-text="slot.label"
                                ></button>
                            </template>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-[10px] uppercase tracking-[0.1em] text-muted">
                            <span class="flex items-center gap-2"><span class="h-3 w-3 rounded border border-line bg-white"></span>Available</span>
                            <span class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-ink"></span>Selected</span>
                            <span class="flex items-center gap-2"><span class="h-3 w-3 rounded border border-line bg-paper"></span>Taken</span>
                        </div>
                    </div>

                    <div class="mt-6 border-t border-line pt-6">
                        <label for="booking-notes" class="label mb-2 block">Notes (optional)</label>
                        <textarea
                            id="booking-notes"
                            name="notes"
                            rows="3"
                            maxlength="500"
                            x-model="notes"
                            placeholder="Low fade, scissor cut on top"
                            class="field min-h-[96px] resize-y"
                        ></textarea>
                        <p class="mt-1.5 text-[11px] leading-5 text-muted">Anything the barber should know before you sit down.</p>
                    </div>
                </section>
            </div>

            <aside class="h-fit xl:sticky xl:top-28">
                <div class="rounded-2xl bg-ink p-7 text-white lg:p-8">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-white/45">Booking summary</p>

                    <dl class="mt-6 space-y-3 text-xs">
                        <div class="flex items-baseline justify-between gap-4">
                            <dt class="text-white/45">Service</dt>
                            <dd class="text-right font-semibold" x-text="selectedService?.name || 'Choose a service'">{{ $firstService?->name ?? 'Choose a service' }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4">
                            <dt class="text-white/45">Barber</dt>
                            <dd class="text-right font-semibold" x-text="barberId ? (selectedBarber?.name || 'Barber') : 'First available'">First available</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4">
                            <dt class="text-white/45">Date</dt>
                            <dd class="text-right font-semibold" x-text="prettyDate() || 'Choose a date'">{{ $firstDay ? \Illuminate\Support\Carbon::parse($firstDay['date'])->format('D, M j, Y') : 'Choose a date' }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4">
                            <dt class="text-white/45">Time</dt>
                            <dd class="text-right font-semibold" x-text="selectedSlotLabel() || '—'">—</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4">
                            <dt class="text-white/45">Duration</dt>
                            <dd class="text-right font-semibold" x-text="selectedService ? selectedService.duration_minutes + ' mins' : '—'">{{ $firstService?->duration_minutes ?? 0 }} mins</dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex items-end justify-between gap-4 border-t border-white/15 pt-5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-white/45">Total</p>
                        <p class="font-display text-5xl leading-none" x-text="selectedService?.price_label || '₱0'">{{ \App\Support\Money::format($firstService?->price ?? 0) }}</p>
                    </div>

                    @auth
                        @if ($user->isCustomer())
                            <button
                                type="submit"
                                :disabled="!canSubmit"
                                class="mt-6 inline-flex w-full cursor-pointer items-center justify-center rounded-full bg-ivory px-6 py-3 text-[11px] font-semibold uppercase tracking-[0.1em] text-ink transition hover:bg-[#d8d4c3] disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Confirm booking
                            </button>
                            <p class="mt-2 text-center text-[10px] leading-4 text-white/40">You will see the booking on My Appointments immediately.</p>
                        @else
                            <x-btn :href="route('admin.dashboard')" variant="ivory" class="mt-6 w-full">Management dashboard</x-btn>
                            <p class="mt-2 text-center text-[10px] leading-4 text-white/40">Management accounts book walk-ins from the desk.</p>
                        @endif
                    @else
                        <x-btn :href="route('login')" variant="ivory" class="mt-6 w-full">Sign in to confirm</x-btn>
                        <p class="mt-2 text-center text-[10px] leading-4 text-white/40">Browsing is open; sign in as a customer to hold the chair.</p>
                    @endauth

                    <p class="mt-4 text-[10px] leading-5 text-white/40">
                        Free cancellation up to {{ $cancelCutoffHours }} hours before your slot. All times are Asia/Manila.
                    </p>
                </div>

                <div class="mt-4 rounded-2xl bg-ivory p-6">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink/45">Before you book</p>
                    <ul class="mt-4 space-y-2 text-[11px] leading-5 text-ink/65">
                        <li>Arrive five minutes early so the chair stays on time.</li>
                        <li>Need to move it? Cancel from My Appointments before the cut-off.</li>
                        <li>Walk-ins are always welcome at the desk.</li>
                    </ul>
                </div>
            </aside>
        </form>
    @endif

    @push('scripts')
        <script>
            window.bookingWizard = function (config) {
                return {
                    services: config.services,
                    barbers: config.barbers,
                    days: config.days,
                    slotsUrl: config.slotsUrl,
                    serviceId: config.serviceId,
                    barberId: config.barberId,
                    date: config.date,
                    startTime: config.startTime,
                    notes: config.notes || '',
                    weekIndex: 0,
                    slots: [],
                    loading: false,
                    error: '',
                    requestId: 0,

                    init() {
                        if (this.date) {
                            const index = this.days.findIndex((day) => day.date === this.date);

                            if (index >= 0) {
                                this.weekIndex = Math.floor(index / 7);
                            }
                        }

                        this.loadSlots();
                    },

                    get selectedService() {
                        return this.services.find((service) => service.id === this.serviceId) || null;
                    },

                    get selectedBarber() {
                        return this.barbers.find((barber) => barber.id === this.barberId) || null;
                    },

                    get visibleDays() {
                        return this.days.slice(this.weekIndex * 7, (this.weekIndex * 7) + 7);
                    },

                    get weekLabel() {
                        return this.visibleDays[0]?.month_year || '';
                    },

                    get maxWeek() {
                        return Math.max(0, Math.floor((this.days.length - 1) / 7));
                    },

                    get canSubmit() {
                        return Boolean(this.serviceId && this.date && this.startTime);
                    },

                    chooseService(serviceId) {
                        this.serviceId = serviceId;
                        this.startTime = null;
                        this.loadSlots();
                    },

                    chooseBarber(barberId) {
                        this.barberId = barberId;
                        this.startTime = null;
                        this.loadSlots();
                    },

                    chooseDate(date) {
                        this.date = date;
                        this.startTime = null;
                        this.loadSlots();
                    },

                    chooseSlot(slot) {
                        if (slot.available) {
                            this.startTime = slot.start;
                        }
                    },

                    prettyDate() {
                        if (!this.date) {
                            return '';
                        }

                        const [year, month, day] = this.date.split('-').map(Number);
                        const parsed = new Date(year, month - 1, day);

                        return parsed.toLocaleDateString('en-US', {
                            weekday: 'short',
                            month: 'short',
                            day: 'numeric',
                            year: 'numeric',
                        });
                    },

                    selectedSlotLabel() {
                        const slot = this.slots.find((candidate) => candidate.start === this.startTime);

                        if (slot) {
                            return slot.label;
                        }

                        if (!this.startTime) {
                            return '';
                        }

                        const [hours, minutes] = this.startTime.split(':').map(Number);
                        const suffix = hours >= 12 ? 'PM' : 'AM';
                        const hour = hours % 12 === 0 ? 12 : hours % 12;

                        return `${hour}:${String(minutes).padStart(2, '0')} ${suffix}`;
                    },

                    async loadSlots() {
                        if (!this.serviceId || !this.date) {
                            this.slots = [];
                            return;
                        }

                        const request = ++this.requestId;
                        this.loading = true;
                        this.error = '';

                        try {
                            const url = new URL(this.slotsUrl, window.location.origin);
                            url.searchParams.set('service_id', this.serviceId);
                            url.searchParams.set('date', this.date);

                            if (this.barberId) {
                                url.searchParams.set('barber_id', this.barberId);
                            }

                            const response = await fetch(url, { headers: { Accept: 'application/json' } });

                            if (!response.ok) {
                                throw new Error('Availability could not be loaded.');
                            }

                            const data = await response.json();

                            if (request !== this.requestId) {
                                return;
                            }

                            this.slots = data.slots || [];

                            if (this.startTime && !this.slots.some((slot) => slot.start === this.startTime && slot.available)) {
                                this.startTime = null;
                            }
                        } catch (exception) {
                            if (request !== this.requestId) {
                                return;
                            }

                            this.slots = [];
                            this.error = 'Times could not be loaded. Please try again.';
                        } finally {
                            if (request === this.requestId) {
                                this.loading = false;
                            }
                        }
                    },
                };
            };
        </script>
    @endpush
</x-layouts.customer>
