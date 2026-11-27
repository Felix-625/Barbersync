<x-layouts.admin
    title="APPOINTMENTS"
    :subtitle="$view === 'week' ? 'Weekly schedule · ' . $rangeStart->format('M j') . ' – ' . $rangeEnd->format('M j, Y') : 'Daily schedule by barber · ' . $date->format('l, F j, Y')"
>
    <x-slot name="actions">
        {{-- Day / Week Toggle --}}
        <div class="inline-flex rounded-full border border-line bg-white p-1 shadow-xs">
            <a
                href="{{ route('admin.appointments.index', array_merge(request()->query(), ['view' => 'day', 'date' => $date->toDateString()])) }}"
                @class([
                    'pill rounded-full px-5 py-2 text-xs font-semibold transition',
                    'bg-ink text-white shadow-xs' => $view === 'day',
                    'text-ink hover:text-ink/70' => $view !== 'day',
                ])
            >
                Day
            </a>
            <a
                href="{{ route('admin.appointments.index', array_merge(request()->query(), ['view' => 'week', 'date' => $date->toDateString()])) }}"
                @class([
                    'pill rounded-full px-5 py-2 text-xs font-semibold transition',
                    'bg-ink text-white shadow-xs' => $view === 'week',
                    'text-ink hover:text-ink/70' => $view !== 'week',
                ])
            >
                Week
            </a>
        </div>

        {{-- Date Navigator --}}
        <div class="flex items-center gap-1">
            @php
                $prevDate = $view === 'week' ? $date->copy()->subWeek()->toDateString() : $date->copy()->subDay()->toDateString();
                $nextDate = $view === 'week' ? $date->copy()->addWeek()->toDateString() : $date->copy()->addDay()->toDateString();
            @endphp
            <a
                href="{{ route('admin.appointments.index', array_merge(request()->query(), ['date' => $prevDate])) }}"
                class="grid h-10 w-10 place-items-center rounded-full border border-line bg-white text-ink transition hover:bg-neutral-100"
                aria-label="Previous {{ $view === 'week' ? 'week' : 'day' }}"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>

            <div class="relative">
                <label class="flex cursor-pointer items-center gap-2 rounded-full border border-line bg-white px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-ink transition hover:bg-neutral-50 shadow-xs">
                    <span>{{ $view === 'week' ? $rangeStart->format('M j') . ' – ' . $rangeEnd->format('M j') : $date->format('M j') }}</span>
                    <input
                        type="date"
                        value="{{ $date->toDateString() }}"
                        class="sr-only"
                        onchange="window.location.href = '{{ route('admin.appointments.index', array_merge(request()->except('date'), ['date' => '__DATE__'])) }}'.replace('__DATE__', this.value)"
                    >
                </label>
            </div>

            <a
                href="{{ route('admin.appointments.index', array_merge(request()->query(), ['date' => $nextDate])) }}"
                class="grid h-10 w-10 place-items-center rounded-full border border-line bg-white text-ink transition hover:bg-neutral-100"
                aria-label="Next {{ $view === 'week' ? 'week' : 'day' }}"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>

        {{-- Walk-in Button --}}
        @can('create', App\Models\Appointment::class)
            <button
                type="button"
                @click="$dispatch('open-walk-in-modal')"
                class="pill inline-flex items-center justify-center gap-2 border border-ink bg-ink px-6 py-3 text-[11px] font-semibold tracking-[0.1em] text-white transition hover:bg-neutral-800 shadow-xs"
            >
                + Walk-in
            </button>
        @endcan
    </x-slot>

    <div
        x-data="appointmentsBoard(@js($boardConfig))"
        class="space-y-6"
    >
        {{-- Status Filter Legend Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-muted">STATUS</span>

                @foreach ($statusOptions as $val => $lbl)
                    @if ($val !== '')
                        @php
                            $isActive = $status?->value === $val;
                            $filterUrl = $isActive
                                ? route('admin.appointments.index', request()->except('status'))
                                : route('admin.appointments.index', array_merge(request()->query(), ['status' => $val]));

                            $badgeClass = match ($val) {
                                'pending' => 'border border-line bg-paper text-muted',
                                'confirmed' => 'border border-ink bg-white text-ink',
                                'in_progress' => 'border border-ink bg-ivory text-ink',
                                'completed' => 'border border-ink bg-ink text-white',
                                default => 'border border-line bg-white text-ink',
                            };
                        @endphp
                        <a
                            href="{{ $filterUrl }}"
                            @class([
                                'inline-flex items-center rounded-full px-3.5 py-1 text-[11px] font-semibold tracking-[0.06em] transition',
                                $badgeClass,
                                'ring-2 ring-ink ring-offset-2' => $isActive,
                                'hover:opacity-85' => ! $isActive,
                            ])
                        >
                            {{ $lbl }}
                        </a>
                    @endif
                @endforeach

                @if ($status)
                    <a
                        href="{{ route('admin.appointments.index', request()->except('status')) }}"
                        class="text-[11px] font-semibold text-muted underline hover:text-ink ml-2"
                    >
                        Clear filter
                    </a>
                @endif
            </div>

            @if (count($allBarbers) > 1 && ! auth()->user()->isBarber())
                <div class="flex items-center gap-2">
                    <label for="barber-filter" class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted">Barber:</label>
                    <select
                        id="barber-filter"
                        class="rounded-full border border-line bg-white px-3 py-1 text-xs font-semibold text-ink"
                        onchange="window.location.href = this.value"
                    >
                        <option value="{{ route('admin.appointments.index', request()->except('barber')) }}">All Barbers</option>
                        @foreach ($allBarbers as $b)
                            <option
                                value="{{ route('admin.appointments.index', array_merge(request()->query(), ['barber' => $b->id])) }}"
                                @selected($barberFilter === $b->id)
                            >
                                {{ $b->user->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        {{-- MAIN CONTENT: Day View or Week View --}}
        @if ($view === 'day')
            {{-- DAY VIEW (CSS Grid Table) --}}
            <div class="card overflow-hidden bg-white rounded-2xl border border-line shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full border-separate border-spacing-0 text-left table-fixed">
                        <thead>
                            <tr>
                                {{-- TIME header column --}}
                                <th class="w-24 border-b border-r border-line bg-ivory px-3 py-4 text-center text-[11px] font-semibold uppercase tracking-[0.12em] text-ink/80">
                                    TIME
                                </th>

                                {{-- Barber header columns --}}
                                @foreach ($columns as $col)
                                    <th class="border-b border-r border-line bg-ivory px-5 py-4 last:border-r-0">
                                        <div class="flex items-center gap-3">
                                            <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink text-sm font-bold text-white uppercase">
                                                {{ substr($col['barber']->user->name, 0, 1) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-ink">{{ $col['barber']->user->name }}</p>
                                                <p class="text-[11px] font-medium text-muted">
                                                    {{ $col['count'] }} {{ Str::plural('booking', $col['count']) }}
                                                </p>
                                            </div>
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $rowIndex => $minutes)
                                <tr class="group">
                                    {{-- Time Label --}}
                                    <td class="border-b border-r border-line bg-white px-2 py-3 text-center text-xs font-semibold text-muted/90 whitespace-nowrap">
                                        {{ \App\Support\Time::display(\App\Support\Time::fromMinutes($minutes)) }}
                                    </td>

                                    {{-- Barber cells --}}
                                    @foreach ($columns as $col)
                                        @php
                                            $cell = $col['cells'][$rowIndex] ?? ['type' => 'off'];
                                        @endphp

                                        <td class="h-16 border-b border-r border-line p-1.5 last:border-r-0 align-middle">
                                            @if ($cell['type'] === 'appointment')
                                                @php
                                                    $statusVal = $cell['status'];
                                                    $cardStyle = match ($statusVal) {
                                                        'completed' => 'bg-ink text-white border-ink',
                                                        'in_progress' => 'bg-ivory text-ink border-ink',
                                                        'confirmed' => 'bg-white text-ink border-ink',
                                                        'pending' => 'bg-paper text-ink border-line',
                                                        default => 'bg-transparent text-muted border-line line-through',
                                                    };
                                                @endphp
                                                <div
                                                    @click="openAppointment({{ $cell['appointment_id'] }})"
                                                    class="h-full w-full rounded-xl border px-3 py-2 flex flex-col justify-center cursor-pointer transition shadow-2xs hover:shadow-sm {{ $cardStyle }}"
                                                >
                                                    <p class="truncate text-xs font-bold leading-tight">
                                                        {{ $cell['client_name'] }}
                                                    </p>
                                                    <p class="truncate text-[11px] {{ $statusVal === 'completed' ? 'text-white/70' : 'text-muted' }} leading-tight mt-0.5">
                                                        {{ $cell['service_label'] }}
                                                    </p>
                                                </div>
                                            @elseif ($cell['type'] === 'break')
                                                <div class="h-full w-full rounded-xl border border-line bg-paper flex items-center justify-center">
                                                    <span class="text-[11px] font-bold tracking-[0.14em] uppercase text-muted">
                                                        BREAK
                                                    </span>
                                                </div>
                                            @elseif ($cell['type'] === 'empty')
                                                @can('create', App\Models\Appointment::class)
                                                    <div
                                                        @click="openWalkInPrefilled({{ $cell['barber_id'] }}, '{{ $cell['time'] }}', '{{ $cell['date'] }}')"
                                                        class="h-full w-full rounded-xl flex items-center justify-center text-muted/60 text-sm font-semibold transition hover:bg-ivory/30 hover:text-ink cursor-pointer"
                                                        title="Add walk-in at {{ $cell['display_time'] }}"
                                                    >
                                                        <span>—</span>
                                                    </div>
                                                @else
                                                    <div class="h-full w-full flex items-center justify-center text-muted/40 text-sm">
                                                        <span>—</span>
                                                    </div>
                                                @endcan
                                            @else
                                                <div class="h-full w-full rounded-xl bg-neutral-100/40 flex items-center justify-center">
                                                    <span class="text-[10px] text-muted/40 uppercase tracking-widest">Off</span>
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            {{-- WEEK VIEW (FullCalendar) --}}
            <div class="card bg-white rounded-2xl border border-line p-5 shadow-sm">
                <div id="week-calendar" class="min-h-[640px]"></div>
            </div>
        @endif

        {{-- SIDE PANEL: Appointment Flyout Drawer --}}
        <div
            x-cloak
            x-show="panelOpen"
            class="fixed inset-0 z-50 overflow-hidden"
            aria-labelledby="slide-over-title"
            role="dialog"
            aria-modal="true"
        >
            <div
                x-show="panelOpen"
                x-transition:enter="ease-in-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in-out duration-300"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-ink/50 backdrop-blur-xs transition-opacity"
                @click="closeAppointment()"
            ></div>

            <div class="fixed inset-y-0 right-0 flex max-w-full pl-10">
                <div
                    x-show="panelOpen"
                    x-transition:enter="transform transition ease-in-out duration-300"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transform transition ease-in-out duration-300"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="w-screen max-w-md bg-white border-l border-line shadow-2xl flex flex-col justify-between"
                >
                    {{-- Drawer Header --}}
                    <div class="p-6 border-b border-line flex items-center justify-between bg-paper/30">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-muted">APPOINTMENT DETAILS</p>
                            <h2 class="mt-1 font-display text-2xl uppercase" x-text="'APPOINTMENT #' + (currentAppointment.id || '')"></h2>
                        </div>
                        <button
                            type="button"
                            @click="closeAppointment()"
                            class="grid h-9 w-9 place-items-center rounded-full border border-line bg-white text-muted hover:text-ink transition"
                            aria-label="Close panel"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Drawer Body --}}
                    <div class="flex-1 overflow-y-auto p-6 space-y-6">
                        {{-- Status Badge Banner --}}
                        <div class="flex items-center justify-between rounded-xl border border-line bg-paper/40 p-4">
                            <span class="text-xs font-semibold uppercase tracking-wider text-muted">Current status</span>
                            <span
                                class="inline-flex items-center rounded-full px-3.5 py-1 text-[11px] font-semibold tracking-[0.06em]"
                                :class="statusBadgeClasses(currentAppointment.status)"
                                x-text="currentAppointment.status_label"
                            ></span>
                        </div>

                        {{-- Details Table / List --}}
                        <div class="space-y-4 text-sm">
                            <div class="flex justify-between border-b border-line/60 pb-3">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted">Customer</span>
                                <div class="text-right">
                                    <template x-if="currentAppointment.customer_url">
                                        <a :href="currentAppointment.customer_url" class="font-bold text-ink underline hover:opacity-80" x-text="currentAppointment.customer"></a>
                                    </template>
                                    <template x-if="!currentAppointment.customer_url">
                                        <span class="font-bold text-ink" x-text="currentAppointment.customer"></span>
                                    </template>
                                    <p class="text-xs text-muted mt-0.5" x-text="currentAppointment.phone || 'Walk-in'"></p>
                                </div>
                            </div>

                            <div class="flex justify-between border-b border-line/60 pb-3">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted">Barber</span>
                                <span class="font-bold text-ink" x-text="currentAppointment.barber"></span>
                            </div>

                            <div class="flex justify-between border-b border-line/60 pb-3">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted">Services</span>
                                <span class="font-bold text-ink text-right" x-text="currentAppointment.services"></span>
                            </div>

                            <div class="flex justify-between border-b border-line/60 pb-3">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted">Schedule</span>
                                <div class="text-right">
                                    <p class="font-bold text-ink" x-text="currentAppointment.date"></p>
                                    <p class="text-xs text-muted mt-0.5" x-text="currentAppointment.time"></p>
                                </div>
                            </div>

                            <div class="flex justify-between border-b border-line/60 pb-3">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted">Booking source</span>
                                <span class="font-semibold text-xs text-ink uppercase tracking-wider" x-text="currentAppointment.source"></span>
                            </div>

                            <div class="flex justify-between border-b border-line/60 pb-3">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted">Total Price</span>
                                <span class="font-bold text-base text-ink" x-text="currentAppointment.total"></span>
                            </div>

                            <template x-if="currentAppointment.paid">
                                <div class="flex justify-between border-b border-line/60 pb-3">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-muted">Paid Amount</span>
                                    <span class="font-bold text-base text-green-700" x-text="currentAppointment.paid"></span>
                                </div>
                            </template>

                            <template x-if="currentAppointment.notes">
                                <div class="pt-2">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-muted">Notes</span>
                                    <p class="mt-1 text-xs text-ink/80 rounded-xl bg-paper/60 p-3" x-text="currentAppointment.notes"></p>
                                </div>
                            </template>
                        </div>

                        {{-- Notice if In Progress --}}
                        <template x-if="currentAppointment.status === 'in_progress'">
                            <div class="rounded-xl border border-ink/20 bg-ivory/50 p-4 text-xs">
                                <p class="font-bold text-ink">Service in progress</p>
                                <p class="mt-1 text-ink/80">To complete this appointment, record the payment at checkout.</p>
                            </div>
                        </template>
                    </div>

                    {{-- Drawer Footer Actions --}}
                    <div class="p-6 border-t border-line bg-paper/20 space-y-3">
                        {{-- If In Progress and has payment URL (Admin / Staff) --}}
                        <template x-if="currentAppointment.payment_url">
                            <a
                                :href="currentAppointment.payment_url"
                                class="pill inline-flex w-full items-center justify-center gap-2 border border-ink bg-ink px-6 py-3.5 text-xs font-semibold tracking-[0.1em] text-white hover:bg-neutral-800 transition shadow-xs"
                            >
                                RECORD PAYMENT &rarr;
                            </a>
                        </template>

                        {{-- Status Actions (Confirm, Start, Cancel, No-show) --}}
                        <template x-for="action in (currentAppointment.actions || [])" :key="action.value">
                            <form :action="currentAppointment.status_url" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" :value="action.value">

                                <button
                                    type="submit"
                                    :class="actionButtonClasses(action.tone)"
                                    class="pill inline-flex w-full items-center justify-center gap-2 px-6 py-3 text-xs font-semibold tracking-[0.1em] transition shadow-2xs mb-2"
                                    x-text="action.label.toUpperCase()"
                                ></button>
                            </form>
                        </template>

                        <button
                            type="button"
                            @click="closeAppointment()"
                            class="pill inline-flex w-full items-center justify-center border border-line bg-white px-6 py-2.5 text-xs font-semibold text-muted hover:text-ink transition"
                        >
                            CLOSE
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- WALK-IN MODAL DIALOG --}}
        @can('create', App\Models\Appointment::class)
            <div
                x-cloak
                x-show="walkInOpen"
                class="fixed inset-0 z-50 overflow-y-auto"
                aria-labelledby="walk-in-title"
                role="dialog"
                aria-modal="true"
            >
                <div
                    x-show="walkInOpen"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-ink/50 backdrop-blur-xs transition-opacity"
                    @click="walkInOpen = false"
                ></div>

                <div class="flex min-h-screen items-center justify-center p-4">
                    <div
                        x-show="walkInOpen"
                        x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="relative w-full max-w-lg rounded-2xl border border-line bg-white p-6 sm:p-8 shadow-2xl"
                    >
                        {{-- Modal Header --}}
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 id="walk-in-title" class="font-display text-2xl uppercase">NEW WALK-IN CHECK-IN</h3>
                                <p class="mt-1 text-xs text-muted">Book and seat a customer directly at the front desk.</p>
                            </div>
                            <button
                                type="button"
                                @click="walkInOpen = false"
                                class="grid h-8 w-8 place-items-center rounded-full border border-line bg-white text-muted hover:text-ink transition"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {{-- Walk-in Form --}}
                        <form method="POST" action="{{ route('admin.appointments.store') }}" class="mt-6 space-y-4">
                            @csrf

                            {{-- Guest vs Registered Customer Switch --}}
                            <div class="rounded-xl border border-line bg-paper/50 p-1 flex">
                                <button
                                    type="button"
                                    @click="walkInCustomerType = 'guest'"
                                    :class="walkInCustomerType === 'guest' ? 'bg-ink text-white shadow-xs' : 'text-ink hover:text-ink/70'"
                                    class="pill flex-1 py-1.5 text-xs font-semibold transition"
                                >
                                    Walk-in Guest
                                </button>
                                <button
                                    type="button"
                                    @click="walkInCustomerType = 'registered'"
                                    :class="walkInCustomerType === 'registered' ? 'bg-ink text-white shadow-xs' : 'text-ink hover:text-ink/70'"
                                    class="pill flex-1 py-1.5 text-xs font-semibold transition"
                                >
                                    Registered Account
                                </button>
                            </div>

                            {{-- Guest Name Input --}}
                            <template x-if="walkInCustomerType === 'guest'">
                                <div>
                                    <label for="walk_in_name" class="block text-xs font-semibold uppercase tracking-wider text-muted">Customer Name</label>
                                    <input
                                        type="text"
                                        id="walk_in_name"
                                        name="walk_in_name"
                                        x-model="walkInForm.walk_in_name"
                                        required
                                        placeholder="e.g. Walk-in Customer"
                                        class="field mt-1.5 w-full"
                                    >
                                </div>
                            </template>

                            {{-- Registered Customer Select --}}
                            <template x-if="walkInCustomerType === 'registered'">
                                <div>
                                    <label for="customer_id" class="block text-xs font-semibold uppercase tracking-wider text-muted">Select Customer</label>
                                    <select
                                        id="customer_id"
                                        name="customer_id"
                                        x-model="walkInForm.customer_id"
                                        required
                                        class="field mt-1.5 w-full"
                                    >
                                        <option value="">Choose registered customer</option>
                                        <template x-for="c in walkInConfig.customers" :key="c.id">
                                            <option :value="c.id" x-text="c.name + (c.phone ? ' (' + c.phone + ')' : '')"></option>
                                        </template>
                                    </select>
                                </div>
                            </template>

                            {{-- Service Select --}}
                            <div>
                                <label for="service_id" class="block text-xs font-semibold uppercase tracking-wider text-muted">Service</label>
                                <select
                                    id="service_id"
                                    name="service_id"
                                    x-model="walkInForm.service_id"
                                    required
                                    class="field mt-1.5 w-full"
                                >
                                    <option value="">Select a service</option>
                                    <template x-for="s in walkInConfig.services" :key="s.id">
                                        <option :value="s.id" x-text="s.name + ' — ' + s.duration_minutes + ' min (' + s.price_label + ')'"></option>
                                    </template>
                                </select>
                            </div>

                            {{-- Barber Select --}}
                            <div>
                                <label for="barber_id" class="block text-xs font-semibold uppercase tracking-wider text-muted">Barber</label>
                                <select
                                    id="barber_id"
                                    name="barber_id"
                                    x-model="walkInForm.barber_id"
                                    class="field mt-1.5 w-full"
                                >
                                    <option value="">Any barber / First available</option>
                                    <template x-for="b in walkInConfig.barbers" :key="b.id">
                                        <option :value="b.id" x-text="b.name"></option>
                                    </template>
                                </select>
                            </div>

                            {{-- Date and Time grid --}}
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="appointment_date" class="block text-xs font-semibold uppercase tracking-wider text-muted">Date</label>
                                    <input
                                        type="date"
                                        id="appointment_date"
                                        name="appointment_date"
                                        x-model="walkInForm.appointment_date"
                                        required
                                        class="field mt-1.5 w-full"
                                    >
                                </div>
                                <div>
                                    <label for="start_time" class="block text-xs font-semibold uppercase tracking-wider text-muted">Time Slot</label>
                                    <select
                                        id="start_time"
                                        name="start_time"
                                        x-model="walkInForm.start_time"
                                        required
                                        class="field mt-1.5 w-full"
                                    >
                                        <option value="">Choose time</option>
                                        @foreach ($rows as $m)
                                            @php $timeVal = \App\Support\Time::fromMinutes($m); @endphp
                                            <option value="{{ $timeVal }}">
                                                {{ \App\Support\Time::display($timeVal) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Notes --}}
                            <div>
                                <label for="walk_in_notes" class="block text-xs font-semibold uppercase tracking-wider text-muted">Notes (optional)</label>
                                <textarea
                                    id="walk_in_notes"
                                    name="notes"
                                    x-model="walkInForm.notes"
                                    rows="2"
                                    placeholder="Special requests or chair preferences..."
                                    class="field mt-1.5 w-full"
                                ></textarea>
                            </div>

                            {{-- Modal Footer --}}
                            <div class="mt-6 flex items-center justify-end gap-3 pt-2">
                                <button
                                    type="button"
                                    @click="walkInOpen = false"
                                    class="pill border border-line bg-white px-5 py-2.5 text-xs font-semibold text-muted hover:text-ink transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    class="pill border border-ink bg-ink px-6 py-2.5 text-xs font-semibold tracking-wider text-white hover:bg-neutral-800 transition shadow-xs"
                                >
                                    CHECK IN WALK-IN
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endcan
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('appointmentsBoard', (config) => ({
                    appointments: config.appointments || {},
                    walkInConfig: config.walkIn || {},
                    panelOpen: false,
                    walkInOpen: false,
                    walkInCustomerType: 'guest',
                    selectedAppointmentId: null,
                    currentAppointment: {},
                    walkInForm: {
                        customer_id: '',
                        walk_in_name: 'Walk-in',
                        service_id: '',
                        barber_id: '',
                        appointment_date: '{{ $date->toDateString() }}',
                        start_time: '{{ \App\Support\Time::fromMinutes($rows[0] ?? 540) }}',
                        notes: '',
                    },

                    init() {
                        window.addEventListener('open-walk-in-modal', () => {
                            this.openWalkInModal();
                        });

                        @if ($view === 'week')
                            this.initCalendar();
                        @endif
                    },

                    openAppointment(id) {
                        if (this.appointments[id]) {
                            this.currentAppointment = this.appointments[id];
                            this.selectedAppointmentId = id;
                            this.panelOpen = true;
                        }
                    },

                    closeAppointment() {
                        this.panelOpen = false;
                        this.selectedAppointmentId = null;
                        this.currentAppointment = {};
                    },

                    openWalkInModal() {
                        this.walkInOpen = true;
                    },

                    openWalkInPrefilled(barberId, time, date) {
                        this.walkInForm.barber_id = barberId || '';
                        this.walkInForm.start_time = time || this.walkInForm.start_time;
                        this.walkInForm.appointment_date = date || '{{ $date->toDateString() }}';
                        this.walkInOpen = true;
                    },

                    statusBadgeClasses(status) {
                        switch (status) {
                            case 'pending': return 'border border-line bg-paper text-muted';
                            case 'confirmed': return 'border border-ink bg-white text-ink';
                            case 'in_progress': return 'border border-ink bg-ivory text-ink';
                            case 'completed': return 'border border-ink bg-ink text-white';
                            case 'cancelled':
                            case 'no_show': return 'border border-line bg-transparent text-muted line-through';
                            default: return 'border border-line bg-paper text-ink';
                        }
                    },

                    actionButtonClasses(tone) {
                        switch (tone) {
                            case 'danger': return 'border border-red-500 bg-transparent text-red-600 hover:bg-red-50';
                            case 'ivory': return 'border border-ink bg-ivory text-ink hover:bg-[#d8d4c3]';
                            case 'primary': return 'border border-ink bg-ink text-white hover:bg-neutral-800';
                            default: return 'border border-ink bg-white text-ink hover:bg-neutral-100';
                        }
                    },

                    initCalendar() {
                        const calendarEl = document.getElementById('week-calendar');
                        if (!calendarEl || !window.FullCalendar) return;

                        const self = this;
                        const calendar = new window.FullCalendar.Calendar(calendarEl, {
                            plugins: [window.FullCalendar.timeGridPlugin, window.FullCalendar.dayGridPlugin],
                            initialView: 'timeGridWeek',
                            initialDate: '{{ $date->toDateString() }}',
                            firstDay: 1, // Monday
                            slotMinTime: '{{ sprintf("%02d", floor($openMinutes / 60)) }}:{{ sprintf("%02d", $openMinutes % 60) }}:00',
                            slotMaxTime: '{{ sprintf("%02d", floor($closeMinutes / 60)) }}:{{ sprintf("%02d", $closeMinutes % 60) }}:00',
                            slotDuration: '00:{{ sprintf("%02d", $step) }}:00',
                            allDaySlot: false,
                            headerToolbar: false,
                            events: '{{ route('admin.appointments.events', ['barber' => $barberFilter]) }}',
                            eventClick(info) {
                                if (info.event.extendedProps && info.event.extendedProps.id) {
                                    self.openAppointment(info.event.extendedProps.id);
                                }
                            },
                            dateClick(info) {
                                @can('create', App\Models\Appointment::class)
                                    const parts = info.dateStr.split('T');
                                    const datePart = parts[0];
                                    const timePart = parts[1] ? parts[1].substring(0, 5) : '';
                                    self.openWalkInPrefilled(null, timePart, datePart);
                                @endcan
                            }
                        });

                        calendar.render();
                    }
                }));
            });
        </script>
    @endpush
</x-layouts.admin>
