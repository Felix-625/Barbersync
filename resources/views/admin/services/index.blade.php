<x-layouts.admin
    title="SERVICES"
    subtitle="The menu behind every booking. Prices are copied onto an appointment when it is created, so editing a service never rewrites history."
>
    <x-slot name="actions">
        <x-btn :href="route('admin.services.create')" size="sm">New service</x-btn>
    </x-slot>

    <div class="grid gap-4 md:grid-cols-3">
        <x-stat-card label="Services" :value="number_format($totalCount)" meta="Everything on the menu" />
        <x-stat-card label="Active" :value="number_format($activeCount)" meta="Bookable online and at the desk" />
        <x-stat-card label="Average price" :value="\App\Support\Money::format($averagePrice)" dark meta="Across the full catalogue" />
    </div>

    <section class="card mt-4 p-5 lg:p-6">
        <form method="GET" action="{{ route('admin.services.index') }}" class="flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="service-search" class="label mb-2 block">Search</label>
                <input id="service-search" name="q" type="search" value="{{ $search }}" placeholder="Name or description" class="field">
            </div>

            <div class="sm:w-44">
                <label for="service-status" class="label mb-2 block">Status</label>
                <select id="service-status" name="status" class="field">
                    <option value="">All services</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="flex gap-2">
                <x-btn type="submit" size="sm">Filter</x-btn>
                @if ($search !== '' || $status !== '')
                    <x-btn :href="route('admin.services.index')" variant="ghost" size="sm">Clear</x-btn>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="mt-2 w-full min-w-[760px] border-separate border-spacing-0 text-left">
                <thead>
                    <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                        <th class="py-4 pr-4 font-semibold">Service</th>
                        <th class="hidden px-4 py-4 font-semibold lg:table-cell">Description</th>
                        <th class="px-4 py-4 font-semibold">Duration</th>
                        <th class="px-4 py-4 font-semibold">Price</th>
                        <th class="px-4 py-4 font-semibold">Bookings</th>
                        <th class="px-4 py-4 font-semibold">Status</th>
                        <th class="py-4 pl-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($services as $service)
                        <tr class="border-t border-line align-middle text-sm">
                            <td class="py-4 pr-4">
                                <p class="font-semibold text-ink">{{ $service->name }}</p>
                                <p class="mt-1 text-[11px] text-muted">{{ $service->duration_minutes }} minutes</p>
                            </td>
                            <td class="hidden max-w-[320px] px-4 py-4 text-xs leading-5 text-muted lg:table-cell">
                                {{ \Illuminate\Support\Str::limit($service->description ?: 'No description yet.', 90) }}
                            </td>
                            <td class="px-4 py-4 text-xs text-muted">{{ $service->duration_minutes }} min</td>
                            <td class="whitespace-nowrap px-4 py-4 font-semibold">{{ \App\Support\Money::format($service->price) }}</td>
                            <td class="px-4 py-4 text-xs text-muted">{{ number_format($service->lines_count) }}</td>
                            <td class="px-4 py-4">
                                <x-badge :status="$service->is_active ? 'active' : 'inactive'">
                                    {{ $service->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="py-4 pl-4">
                                <div class="flex items-center justify-end gap-2">
                                    <x-btn :href="route('admin.services.edit', $service)" variant="secondary" size="sm">Edit</x-btn>

                                    <form method="POST" action="{{ route('admin.services.toggle', $service) }}" onsubmit="return confirm('{{ $service->is_active ? 'Deactivate' : 'Activate' }} {{ $service->name }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <x-btn type="submit" variant="ghost" size="sm">
                                            {{ $service->is_active ? 'Deactivate' : 'Activate' }}
                                        </x-btn>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-14 text-center">
                                <p class="font-display text-3xl">NO SERVICES FOUND</p>
                                <p class="mt-2 text-xs text-muted">Clear the filters or add the first service.</p>
                                <x-btn :href="route('admin.services.create')" variant="secondary" size="sm" class="mt-4">Add a service</x-btn>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($services->hasPages())
            <div class="mt-6 border-t border-line pt-5">
                {{ $services->links() }}
            </div>
        @endif
    </section>
</x-layouts.admin>
