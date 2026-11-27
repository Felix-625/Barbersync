<x-layouts.admin
    title="PAYMENTS"
    subtitle="History of customer payments, official receipts and barber commissions"
>
    <x-slot name="actions">
        @if ($inProgressAppointments->isNotEmpty())
            <a
                href="{{ route('admin.payments.create', ['appointment_id' => $inProgressAppointments->first()->id]) }}"
                class="pill inline-flex items-center justify-center gap-2 border border-ink bg-ink px-6 py-3 text-[11px] font-semibold tracking-[0.1em] text-white hover:bg-neutral-800 transition shadow-xs"
            >
                + Record payment
            </a>
        @endif
    </x-slot>

    <div class="space-y-6">
        {{-- Summary Stat Cards --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card
                label="Total Revenue"
                :value="\App\Support\Money::format($totalAmount)"
                :meta="number_format($paymentCount) . ' completed ' . Str::plural('transaction', $paymentCount)"
                dark
            />
            <x-stat-card
                label="Average Ticket"
                :value="\App\Support\Money::format($averageTicket)"
                meta="Average spend per visit"
            />
            <x-stat-card
                label="Barber Commissions"
                :value="\App\Support\Money::format($totalCommission)"
                meta="Earned by chairs"
            />
        </div>

        {{-- Pending In-Progress Checkout Banner --}}
        @if ($inProgressAppointments->isNotEmpty())
            <div class="rounded-2xl border border-ink/20 bg-ivory p-5 sm:p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-grid h-2 w-2 rounded-full bg-ink"></span>
                            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-ink">READY FOR CHECKOUT</p>
                        </div>
                        <p class="mt-1 text-sm font-bold text-ink">
                            {{ $inProgressAppointments->count() }} {{ Str::plural('service', $inProgressAppointments->count()) }} currently in progress
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($inProgressAppointments as $inProg)
                            <a
                                href="{{ route('admin.payments.create', ['appointment_id' => $inProg->id]) }}"
                                class="pill inline-flex items-center gap-2 rounded-full border border-ink bg-white px-4 py-2 text-xs font-semibold text-ink hover:bg-neutral-50 transition shadow-xs"
                            >
                                <span>{{ $inProg->customerName() }} ({{ $inProg->barber?->user?->name }})</span>
                                <span class="text-muted font-normal">&rarr; Checkout</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Search and Filter Toolbar --}}
        <div class="card rounded-2xl bg-white p-5 border border-line shadow-sm">
            <form method="GET" action="{{ route('admin.payments.index') }}" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
                <div class="flex flex-1 flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    {{-- Search Input --}}
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                        </svg>
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Search receipt no, customer, barber or GCash ref..."
                            class="field h-10 w-full pl-10 text-xs"
                        >
                    </div>

                    {{-- Method Filter --}}
                    <select
                        name="method"
                        class="field h-10 text-xs px-3 min-w-[130px]"
                        onchange="this.form.submit()"
                    >
                        <option value="">All Methods</option>
                        <option value="cash" @selected($method === 'cash')>Cash</option>
                        <option value="gcash" @selected($method === 'gcash')>GCash</option>
                        <option value="card" @selected($method === 'card')>Card</option>
                    </select>

                    {{-- Date Filter --}}
                    <input
                        type="date"
                        name="date"
                        value="{{ $date }}"
                        class="field h-10 text-xs px-3"
                        onchange="this.form.submit()"
                    >
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="submit"
                        class="pill rounded-full border border-ink bg-ink px-5 py-2 text-xs font-semibold text-white hover:bg-neutral-800 transition"
                    >
                        Filter
                    </button>
                    @if ($search || $method || $date)
                        <a
                            href="{{ route('admin.payments.index') }}"
                            class="text-xs font-semibold text-muted underline hover:text-ink px-2"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Payments Table --}}
        <div class="card overflow-hidden rounded-2xl bg-white border border-line shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] border-separate border-spacing-0 text-left">
                    <thead>
                        <tr class="bg-paper/50 text-[10px] uppercase tracking-[0.14em] text-muted">
                            <th class="py-3.5 pl-6 pr-4 font-semibold border-b border-line">Receipt No</th>
                            <th class="py-3.5 px-4 font-semibold border-b border-line">Date &amp; Time</th>
                            <th class="py-3.5 px-4 font-semibold border-b border-line">Customer</th>
                            <th class="py-3.5 px-4 font-semibold border-b border-line">Barber</th>
                            <th class="py-3.5 px-4 font-semibold border-b border-line">Method</th>
                            <th class="py-3.5 px-4 font-semibold border-b border-line">Services</th>
                            <th class="py-3.5 px-4 font-semibold border-b border-line text-right">Amount</th>
                            <th class="py-3.5 px-4 font-semibold border-b border-line text-right">Commission</th>
                            <th class="py-3.5 pl-4 pr-6 font-semibold border-b border-line text-right">Receipt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($payments as $payment)
                            @php
                                $appt = $payment->appointment;
                            @endphp
                            <tr class="text-xs transition hover:bg-neutral-50/70">
                                <td class="py-3.5 pl-6 pr-4 font-mono font-bold text-ink">
                                    {{ $payment->receipt_no }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-muted">
                                    {{ $payment->paid_at->format('M j, Y · g:i A') }}
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-ink">
                                    @if ($appt?->customer)
                                        <a href="{{ route('admin.customers.show', $appt->customer) }}" class="underline hover:opacity-80">
                                            {{ $appt->customerName() }}
                                        </a>
                                    @else
                                        {{ $appt?->customerName() ?? 'Customer' }}
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-muted">
                                    {{ $appt?->barber?->user?->name ?? 'Barber' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider',
                                        'bg-paper border border-line text-ink' => $payment->method->value === 'cash',
                                        'bg-ivory border border-ink/20 text-ink' => $payment->method->value === 'gcash',
                                        'bg-neutral-900 text-white' => $payment->method->value === 'card',
                                    ])>
                                        {{ $payment->method->label() }}
                                    </span>
                                    @if ($payment->reference_no)
                                        <p class="mt-0.5 font-mono text-[10px] text-muted">
                                            ref: {{ $payment->reference_no }}
                                        </p>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 max-w-[200px] truncate text-muted" title="{{ $appt?->serviceNames() }}">
                                    {{ $appt?->serviceNames() ?? '—' }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-display text-base font-bold text-ink whitespace-nowrap">
                                    {{ \App\Support\Money::format($payment->amount) }}
                                    @if ((float) $payment->discount > 0)
                                        <span class="block text-[10px] font-sans font-normal text-muted">
                                            (disc: -{{ \App\Support\Money::format($payment->discount) }})
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right text-muted whitespace-nowrap">
                                    <span class="font-semibold text-ink">{{ \App\Support\Money::format($payment->commission_amount) }}</span>
                                    <span class="block text-[10px]">
                                        ({{ $appt?->barber?->commission_rate ?? 40 }}%)
                                    </span>
                                </td>
                                <td class="py-3.5 pl-4 pr-6 text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('admin.payments.print', $payment) }}"
                                        class="pill inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3.5 py-1.5 text-[11px] font-semibold text-ink hover:bg-neutral-50 transition shadow-2xs"
                                    >
                                        <svg class="h-3.5 w-3.5 text-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                        </svg>
                                        <span>Print</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-muted">
                                    <p class="font-display text-2xl uppercase">NO PAYMENTS RECORDED YET</p>
                                    <p class="mt-1 text-xs">Payments will appear here once in-progress appointments are checked out.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="border-t border-line p-4">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
