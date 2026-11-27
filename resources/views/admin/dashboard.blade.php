<x-layouts.admin
    title="DASHBOARD"
    :subtitle="$subtitle"
>
    <x-slot name="actions">
        <a
            href="{{ route('admin.appointments.index', ['_walk_in' => 1]) }}"
            class="pill inline-flex items-center justify-center gap-2 border border-ink bg-ink px-6 py-3 text-[11px] font-semibold tracking-[0.1em] text-white hover:bg-neutral-800 transition shadow-xs"
        >
            + Walk-in
        </a>

        <x-avatar :name="auth()->user()->name" size="md" />
    </x-slot>

    <div class="space-y-6">
        {{-- Four Summary KPI Cards --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {{-- Today's Appointments --}}
            <x-stat-card
                label="TODAY'S APPOINTMENTS"
                :value="$todayAppointmentsCount"
                :meta="$todayCompletedCount . ' completed · ' . $todayRemainingCount . ' remaining'"
            />

            {{-- Pending Bookings (Clickable link to appointments filter) --}}
            <a href="{{ route('admin.appointments.index', ['status' => 'pending']) }}" class="block transition hover:opacity-95">
                <x-stat-card
                    label="PENDING BOOKINGS"
                    :value="$pendingBookingsCount"
                    meta="Awaiting confirmation"
                />
            </a>

            {{-- Today's Income (Dark Card Variant) --}}
            <x-stat-card
                label="TODAY'S INCOME"
                :value="\App\Support\Money::format($todayIncome)"
                :meta="$incomeComparison"
                dark
            />

            {{-- Barbers on Duty --}}
            <x-stat-card
                label="BARBERS ON DUTY"
                :value="$barbersDutyRatio"
                :meta="$barbersOnDutyNames ?: 'None scheduled today'"
            />
        </div>

        {{-- Main Dashboard Layout: Today's Schedule on Left, Analytics Cards on Right --}}
        <div class="grid gap-6 lg:grid-cols-[1.6fr_1fr] items-start">
            {{-- LEFT: Today's Schedule Table --}}
            <div class="card overflow-hidden rounded-2xl bg-white border border-line shadow-sm">
                <div class="p-6 border-b border-line flex items-center justify-between">
                    <h2 class="font-display text-2xl uppercase tracking-wider text-ink">
                        TODAY'S SCHEDULE
                    </h2>
                    <a
                        href="{{ route('admin.appointments.index') }}"
                        class="text-xs font-semibold text-ink underline hover:opacity-80 transition"
                    >
                        View calendar
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-separate border-spacing-0 text-left">
                        <thead>
                            <tr class="bg-ivory text-[10px] uppercase tracking-[0.14em] text-ink/80">
                                <th class="py-3.5 pl-6 pr-4 font-semibold border-b border-line">TIME</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line">CUSTOMER</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line">SERVICE</th>
                                <th class="py-3.5 px-4 font-semibold border-b border-line">BARBER</th>
                                <th class="py-3.5 pl-4 pr-6 font-semibold border-b border-line text-right">STATUS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-xs">
                            @forelse ($todaySchedule as $appt)
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="py-3.5 pl-6 pr-4 font-semibold text-ink whitespace-nowrap">
                                        {{ \App\Support\Time::display($appt->start_time) }}
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-ink">
                                        @if ($appt->customer)
                                            <a href="{{ route('admin.customers.show', $appt->customer) }}" class="underline hover:opacity-80">
                                                {{ $appt->customerName() }}
                                            </a>
                                        @else
                                            {{ $appt->customerName() }}
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-muted max-w-[180px] truncate" title="{{ $appt->serviceNames() }}">
                                        {{ $appt->serviceNames() }}
                                    </td>
                                    <td class="py-3.5 px-4 text-muted">
                                        {{ $appt->barber?->user?->name ?? 'Unassigned' }}
                                    </td>
                                    <td class="py-3.5 pl-4 pr-6 text-right whitespace-nowrap">
                                        <x-badge :status="$appt->status" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-muted">
                                        <p class="font-display text-2xl uppercase">NO APPOINTMENTS TODAY</p>
                                        <p class="mt-1 text-xs">Walk-ins can be added from the appointment board.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- RIGHT: Top Services & Weekly Bookings --}}
            <div class="space-y-6">
                {{-- TOP SERVICES (Plain CSS Horizontal Bars) --}}
                <div class="card rounded-2xl bg-white p-6 border border-line shadow-sm">
                    <h3 class="font-display text-2xl uppercase tracking-wider text-ink mb-6">
                        TOP SERVICES
                    </h3>

                    <div class="space-y-4">
                        @foreach ($topServices as $service)
                            <div>
                                <div class="flex items-center justify-between text-xs font-semibold text-ink mb-1.5">
                                    <span>{{ $service['name'] }}</span>
                                    <span>{{ $service['percentage'] }}%</span>
                                </div>
                                <div class="w-full bg-paper rounded-full h-2.5 overflow-hidden">
                                    <div
                                        class="bg-ink h-2.5 rounded-full transition-all duration-300"
                                        style="width: {{ $service['percentage'] }}%"
                                    ></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- WEEKLY BOOKINGS (Plain CSS Vertical Bars) --}}
                <div class="card rounded-2xl bg-white p-6 border border-line shadow-sm">
                    <h3 class="font-display text-2xl uppercase tracking-wider text-ink mb-2">
                        WEEKLY BOOKINGS
                    </h3>

                    <div class="flex items-end justify-between gap-2 h-44 pt-4 px-1">
                        @foreach ($weeklyDays as $day)
                            <div class="flex flex-col items-center flex-1 h-full justify-end gap-2.5">
                                <div
                                    class="w-full max-w-[34px] rounded-xl transition-all duration-300 {{ $day['is_today'] ? 'bg-ink' : 'bg-ivory' }}"
                                    style="height: {{ $day['height_percent'] }}%"
                                    title="{{ $day['date']->format('l') }}: {{ $day['count'] }} bookings"
                                ></div>
                                <span class="text-xs {{ $day['is_today'] ? 'font-bold text-ink' : 'font-medium text-muted' }}">
                                    {{ $day['letter'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
