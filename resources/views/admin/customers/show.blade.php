<x-layouts.admin
    :title="$customer->name"
    subtitle="Customer profile, visit history and money collected."
>
    <x-slot name="actions">
        <x-btn :href="route('admin.customers.index')" variant="secondary" size="sm">Back to customers</x-btn>
        <x-btn :href="route('admin.search.index', ['q' => $customer->email])" variant="ghost" size="sm">Search activity</x-btn>
    </x-slot>

    <div class="grid gap-4 xl:grid-cols-[1fr_1.6fr]">
        <section class="card p-6 lg:p-8">
            <div class="flex items-start gap-5">
                <x-avatar :name="$customer->name" size="xl" />
                <div class="min-w-0">
                    <p class="label">Customer</p>
                    <h2 class="mt-2 font-display text-4xl leading-[0.9]">{{ $customer->name }}</h2>
                    <div class="mt-3">
                        <x-badge :status="$customer->is_active ? 'active' : 'inactive'">
                            {{ $customer->is_active ? 'Active account' : 'Inactive account' }}
                        </x-badge>
                    </div>
                </div>
            </div>

            <dl class="mt-7 space-y-4 border-t border-line pt-6 text-xs">
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="uppercase tracking-[0.14em] text-muted">Email</dt>
                    <dd class="text-right font-semibold">{{ $customer->email }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="uppercase tracking-[0.14em] text-muted">Mobile</dt>
                    <dd class="text-right font-semibold">{{ $customer->phone ? \App\Support\Phone::format($customer->phone) : 'Not set' }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="uppercase tracking-[0.14em] text-muted">Joined</dt>
                    <dd class="text-right font-semibold">{{ $customer->created_at?->format('F j, Y') }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="uppercase tracking-[0.14em] text-muted">Customer ID</dt>
                    <dd class="text-right font-semibold">#{{ str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT) }}</dd>
                </div>
            </dl>
        </section>

        <div class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat-card label="Paid" :value="\App\Support\Money::format($totalPaid)" meta="Across all receipts" />
                <x-stat-card label="Completed" :value="number_format($completedCount)" meta="Finished visits" />
                <x-stat-card label="Upcoming" :value="number_format($upcomingCount)" dark meta="Booked from today onward" />
            </div>

            <section class="card p-6 lg:p-8">
                <p class="label">Visit history</p>
                <h2 class="mt-2 text-3xl">EVERY APPOINTMENT</h2>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[640px] border-separate border-spacing-0 text-left">
                        <thead>
                            <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                                <th class="py-3 pr-4 font-semibold">When</th>
                                <th class="px-4 py-3 font-semibold">Barber</th>
                                <th class="px-4 py-3 font-semibold">Services</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="py-3 pl-4 text-right font-semibold">Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($customer->appointments as $appointment)
                                <tr class="border-t border-line align-middle text-sm">
                                    <td class="whitespace-nowrap py-4 pr-4">
                                        <p class="font-semibold">{{ $appointment->appointment_date->format('M j, Y') }}</p>
                                        <p class="mt-0.5 text-[11px] text-muted">{{ \App\Support\Time::display($appointment->start_time) }}–{{ \App\Support\Time::display($appointment->end_time) }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-xs text-muted">{{ $appointment->barber?->user?->name ?? 'Unknown barber' }}</td>
                                    <td class="max-w-[230px] px-4 py-4 text-xs leading-5 text-muted">{{ $appointment->serviceNames() }}</td>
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
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center">
                                        <p class="font-display text-3xl">NO APPOINTMENTS YET</p>
                                        <p class="mt-2 text-xs text-muted">This customer has not booked a chair.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
