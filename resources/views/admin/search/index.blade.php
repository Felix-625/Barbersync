<x-layouts.admin
    title="SEARCH"
    :subtitle="$query !== '' ? 'Results for “'.$query.'” across customers, appointments and receipts.' : 'One search box for the customer book, appointment history and receipt numbers.'"
>
    <x-slot name="actions">
        <x-btn :href="route('admin.customers.index')" variant="secondary" size="sm">Customer book</x-btn>
    </x-slot>

    @if ($query === '')
        <div class="grid gap-4 xl:grid-cols-[1.4fr_1fr]">
            <section class="card p-7 lg:p-10">
                <p class="label">Start here</p>
                <h2 class="mt-3 font-display text-5xl leading-[0.86]">SEARCH THE SHOP</h2>
                <p class="mt-5 max-w-xl text-sm leading-7 text-muted">
                    Use the search box in the header, or start with one of these examples. Matching is case-insensitive on PostgreSQL.
                </p>

                <div class="mt-7 grid gap-2 sm:grid-cols-2">
                    @foreach ([
                        ['Juan Santos', 'Find a customer by name'],
                        ['09', 'Find a mobile number'],
                        ['Hair + Beard', 'Find bookings by service'],
                        ['2026-11-26', 'Find every booking on a date'],
                        ['BS-', 'Find a receipt number'],
                        ['GC-', 'Find a GCash reference'],
                    ] as [$example, $description])
                        <a href="{{ route('admin.search.index', ['q' => $example]) }}" class="rounded-xl border border-line p-4 transition hover:border-ink/30 hover:bg-paper/60">
                            <p class="text-xs font-semibold">{{ $example }}</p>
                            <p class="mt-1 text-[11px] leading-4 text-muted">{{ $description }}</p>
                        </a>
                    @endforeach
                </div>
            </section>

            <aside class="rounded-2xl bg-ivory p-7 lg:p-9">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink/45">What is searched</p>
                <ul class="mt-5 space-y-3 text-xs leading-6 text-ink/70">
                    <li class="flex gap-3"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>Customer name, email and mobile number</li>
                    <li class="flex gap-3"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>Walk-in names, barber names and service names</li>
                    <li class="flex gap-3"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>Receipt numbers and GCash references</li>
                    <li class="flex gap-3"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>A full date in YYYY-MM-DD form</li>
                </ul>
            </aside>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-ink px-6 py-5 text-white">
            <p class="text-xs">
                <span class="font-semibold">{{ number_format($totalResults) }}</span>
                {{ \Illuminate\Support\Str::plural('result', $totalResults) }} for
                <span class="text-ivory">“{{ $query }}”</span>
            </p>
            <a href="{{ route('admin.search.index') }}" class="text-[10px] font-semibold uppercase tracking-[0.14em] text-white/60 transition hover:text-white">Clear search</a>
        </div>

        @if ($totalResults === 0)
            <div class="card mt-4 p-10 text-center lg:p-14">
                <p class="font-display text-5xl leading-none">NOTHING MATCHED</p>
                <p class="mx-auto mt-4 max-w-md text-xs leading-6 text-muted">
                    Check the spelling, try a mobile number without spaces, or use a full date such as {{ now()->format('Y-m-d') }}.
                </p>
            </div>
        @else
            <div class="mt-4 space-y-4">
                @if ($customers->isNotEmpty())
                    <section class="card p-6 lg:p-8">
                        <div class="flex items-end justify-between gap-4">
                            <div>
                                <p class="label">Customers</p>
                                <h2 class="mt-2 text-3xl">MATCHING ACCOUNTS</h2>
                            </div>
                            <span class="text-[10px] uppercase tracking-[0.12em] text-muted">{{ $customers->count() }} shown</span>
                        </div>

                        <div class="mt-5 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($customers as $customer)
                                <a href="{{ route('admin.customers.show', $customer) }}" class="flex items-center gap-3 rounded-xl border border-line p-4 transition hover:border-ink/30 hover:bg-paper/60">
                                    <x-avatar :name="$customer->name" />
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold">{{ $customer->name }}</p>
                                        <p class="mt-0.5 truncate text-[11px] text-muted">{{ $customer->email }}</p>
                                        <p class="mt-0.5 text-[10px] uppercase tracking-[0.1em] text-muted">{{ number_format($customer->appointments_count) }} bookings</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($appointments->isNotEmpty())
                    <section class="card p-6 lg:p-8">
                        <div class="flex items-end justify-between gap-4">
                            <div>
                                <p class="label">Appointments</p>
                                <h2 class="mt-2 text-3xl">MATCHING BOOKINGS</h2>
                            </div>
                            <span class="text-[10px] uppercase tracking-[0.12em] text-muted">{{ $appointments->count() }} shown</span>
                        </div>

                        <div class="mt-5 overflow-x-auto">
                            <table class="w-full min-w-[760px] border-separate border-spacing-0 text-left">
                                <thead>
                                    <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                                        <th class="py-3 pr-4 font-semibold">When</th>
                                        <th class="px-4 py-3 font-semibold">Customer</th>
                                        <th class="px-4 py-3 font-semibold">Barber</th>
                                        <th class="px-4 py-3 font-semibold">Services</th>
                                        <th class="px-4 py-3 font-semibold">Status</th>
                                        <th class="py-3 pl-4 text-right font-semibold">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($appointments as $appointment)
                                        <tr class="border-t border-line align-middle text-sm">
                                            <td class="whitespace-nowrap py-4 pr-4">
                                                <p class="font-semibold">{{ $appointment->appointment_date->format('M j, Y') }}</p>
                                                <p class="mt-0.5 text-[11px] text-muted">{{ \App\Support\Time::display($appointment->start_time) }}</p>
                                            </td>
                                            <td class="px-4 py-4 text-xs">
                                                @if ($appointment->customer)
                                                    <a href="{{ route('admin.customers.show', $appointment->customer) }}" class="font-semibold hover:underline">{{ $appointment->customer->name }}</a>
                                                @else
                                                    <span class="text-muted">{{ $appointment->walk_in_name ?? 'Walk-in' }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-4 text-xs text-muted">{{ $appointment->barber?->user?->name ?? 'Unknown' }}</td>
                                            <td class="max-w-[220px] px-4 py-4 text-xs leading-5 text-muted">{{ $appointment->serviceNames() }}</td>
                                            <td class="px-4 py-4"><x-badge :status="$appointment->status" /></td>
                                            <td class="whitespace-nowrap py-4 pl-4 text-right text-xs">
                                                @if ($appointment->payment)
                                                    <p class="font-semibold">{{ \App\Support\Money::format($appointment->payment->amount) }}</p>
                                                    <p class="mt-0.5 text-[10px] uppercase tracking-[0.08em] text-muted">{{ $appointment->payment->receipt_no }}</p>
                                                @else
                                                    <span class="text-muted">Unpaid</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif

                @if ($payments->isNotEmpty())
                    <section class="card p-6 lg:p-8">
                        <div class="flex items-end justify-between gap-4">
                            <div>
                                <p class="label">Receipts</p>
                                <h2 class="mt-2 text-3xl">MATCHING PAYMENTS</h2>
                            </div>
                            <span class="text-[10px] uppercase tracking-[0.12em] text-muted">{{ $payments->count() }} shown</span>
                        </div>

                        <div class="mt-5 overflow-x-auto">
                            <table class="w-full min-w-[720px] border-separate border-spacing-0 text-left">
                                <thead>
                                    <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                                        <th class="py-3 pr-4 font-semibold">Receipt</th>
                                        <th class="px-4 py-3 font-semibold">Customer</th>
                                        <th class="px-4 py-3 font-semibold">Barber</th>
                                        <th class="px-4 py-3 font-semibold">Method</th>
                                        <th class="px-4 py-3 font-semibold">Paid at</th>
                                        <th class="py-3 pl-4 text-right font-semibold">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($payments as $payment)
                                        <tr class="border-t border-line align-middle text-sm">
                                            <td class="py-4 pr-4">
                                                <p class="font-semibold">{{ $payment->receipt_no }}</p>
                                                @if ($payment->reference_no)
                                                    <p class="mt-0.5 text-[10px] uppercase tracking-[0.08em] text-muted">{{ $payment->reference_no }}</p>
                                                @endif
                                            </td>
                                            <td class="px-4 py-4 text-xs">
                                                @if ($payment->appointment?->customer)
                                                    <a href="{{ route('admin.customers.show', $payment->appointment->customer) }}" class="font-semibold hover:underline">{{ $payment->appointment->customer->name }}</a>
                                                @else
                                                    <span class="text-muted">{{ $payment->appointment?->walk_in_name ?? 'Walk-in' }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-4 text-xs text-muted">{{ $payment->appointment?->barber?->user?->name ?? 'Unknown' }}</td>
                                            <td class="px-4 py-4 text-xs text-muted">{{ $payment->method->label() }}</td>
                                            <td class="whitespace-nowrap px-4 py-4 text-xs text-muted">{{ $payment->paid_at?->format('M j, Y g:i A') }}</td>
                                            <td class="whitespace-nowrap py-4 pl-4 text-right font-semibold">{{ \App\Support\Money::format($payment->amount) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            </div>
        @endif
    @endif
</x-layouts.admin>
