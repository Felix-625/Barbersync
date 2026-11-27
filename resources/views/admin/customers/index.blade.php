<x-layouts.admin
    title="CUSTOMERS"
    subtitle="Search the customer book and open a profile to see every appointment and payment attached to it."
>
    <x-slot name="actions">
        <x-btn :href="route('admin.search.index')" variant="secondary" size="sm">Global search</x-btn>
    </x-slot>

    <div class="grid gap-4 md:grid-cols-3">
        <x-stat-card label="Customers" :value="number_format($totalCount)" meta="Registered customer accounts" />
        <x-stat-card label="New this month" :value="number_format($newThisMonth)" meta="Accounts created since the 1st" />
        <x-stat-card label="Booking history" value="LIVE" dark meta="Every appointment and receipt stays attached" />
    </div>

    <section class="card mt-4 p-5 lg:p-6">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="customer-search" class="label mb-2 block">Search</label>
                <input id="customer-search" name="q" type="search" value="{{ $search }}" placeholder="Name, email or mobile number" class="field">
            </div>

            <div class="sm:w-44">
                <label for="customer-status" class="label mb-2 block">Account</label>
                <select id="customer-status" name="status" class="field">
                    <option value="">All accounts</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="flex gap-2">
                <x-btn type="submit" size="sm">Search</x-btn>
                @if ($search !== '' || $status !== '')
                    <x-btn :href="route('admin.customers.index')" variant="ghost" size="sm">Clear</x-btn>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="mt-2 w-full min-w-[780px] border-separate border-spacing-0 text-left">
                <thead>
                    <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                        <th class="py-4 pr-4 font-semibold">Customer</th>
                        <th class="px-4 py-4 font-semibold">Bookings</th>
                        <th class="px-4 py-4 font-semibold">Last visit</th>
                        <th class="px-4 py-4 font-semibold">Joined</th>
                        <th class="px-4 py-4 font-semibold">Account</th>
                        <th class="py-4 pl-4 text-right font-semibold">Profile</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr class="border-t border-line align-middle text-sm">
                            <td class="py-4 pr-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$customer->name" />
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="font-semibold text-ink hover:underline">{{ $customer->name }}</a>
                                        <p class="mt-0.5 truncate text-[11px] text-muted">{{ $customer->email }}</p>
                                        <p class="mt-0.5 text-[11px] text-muted">{{ $customer->phone ? \App\Support\Phone::format($customer->phone) : 'No mobile number' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs text-muted">{{ number_format($customer->appointments_count) }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-muted">
                                {{ $customer->last_visit ? \Illuminate\Support\Carbon::parse($customer->last_visit)->format('M j, Y') : 'No visits yet' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-muted">{{ $customer->created_at?->format('M j, Y') }}</td>
                            <td class="px-4 py-4">
                                <x-badge :status="$customer->is_active ? 'active' : 'inactive'">
                                    {{ $customer->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="py-4 pl-4 text-right">
                                <x-btn :href="route('admin.customers.show', $customer)" variant="secondary" size="sm">View</x-btn>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-14 text-center">
                                <p class="font-display text-3xl">NO CUSTOMERS FOUND</p>
                                <p class="mt-2 text-xs text-muted">Try a different name, email or mobile number.</p>
                                @if ($search !== '' || $status !== '')
                                    <x-btn :href="route('admin.customers.index')" variant="secondary" size="sm" class="mt-4">Clear search</x-btn>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="mt-6 border-t border-line pt-5">{{ $customers->links() }}</div>
        @endif
    </section>
</x-layouts.admin>
