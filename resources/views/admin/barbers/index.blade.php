@php
    $dayNames = [0 => 'Sun', 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat'];
@endphp

<x-layouts.admin
    title="BARBERS"
    subtitle="Profiles, weekly shifts, breaks and commission. Deactivating a barber keeps every past appointment and payment intact."
>
    <x-slot name="actions">
        <x-btn :href="route('admin.barbers.create')" size="sm">Add barber</x-btn>
        <x-btn :href="route('admin.users.index')" variant="secondary" size="sm">Users &amp; roles</x-btn>
    </x-slot>

    <div class="grid gap-4 md:grid-cols-3">
        <x-stat-card label="Chairs" :value="number_format($totalCount)" meta="Barber profiles on record" />
        <x-stat-card label="Active" :value="number_format($activeCount)" meta="Accepting bookings and able to sign in" />
        <x-stat-card label="Commission" value="40%" dark meta="Default rate; editable per barber" />
    </div>

    <section class="card mt-4 p-5 lg:p-6">
        <form method="GET" action="{{ route('admin.barbers.index') }}" class="flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="barber-search" class="label mb-2 block">Search</label>
                <input id="barber-search" name="q" type="search" value="{{ $search }}" placeholder="Name, email, phone or specialty" class="field">
            </div>

            <div class="sm:w-44">
                <label for="barber-status" class="label mb-2 block">Status</label>
                <select id="barber-status" name="status" class="field">
                    <option value="">All barbers</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="flex gap-2">
                <x-btn type="submit" size="sm">Filter</x-btn>
                @if ($search !== '' || $status !== '')
                    <x-btn :href="route('admin.barbers.index')" variant="ghost" size="sm">Clear</x-btn>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="mt-2 w-full min-w-[900px] border-separate border-spacing-0 text-left">
                <thead>
                    <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                        <th class="py-4 pr-4 font-semibold">Barber</th>
                        <th class="px-4 py-4 font-semibold">Specialty</th>
                        <th class="px-4 py-4 font-semibold">Weekly schedule</th>
                        <th class="px-4 py-4 font-semibold">Commission</th>
                        <th class="px-4 py-4 font-semibold">Bookings</th>
                        <th class="px-4 py-4 font-semibold">Status</th>
                        <th class="py-4 pl-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($barbers as $barber)
                        @php
                            $schedule = $barber->schedules->sortBy('day_of_week');
                            $openDays = $schedule->pluck('day_of_week')->map(fn ($day) => $dayNames[$day] ?? '?')->implode(', ');
                            $first = $schedule->sortBy('start_time')->first();
                            $last = $schedule->sortByDesc('end_time')->first();
                        @endphp
                        <tr class="border-t border-line align-middle text-sm">
                            <td class="py-4 pr-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$barber->user->name" />
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.barbers.edit', $barber) }}" class="font-semibold text-ink hover:underline">{{ $barber->user->name }}</a>
                                        <p class="mt-0.5 truncate text-[11px] text-muted">{{ $barber->user->email }}</p>
                                        <p class="mt-0.5 text-[11px] text-muted">{{ $barber->user->phone ? \App\Support\Phone::format($barber->user->phone) : 'No mobile number' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="max-w-[190px] px-4 py-4 text-xs leading-5 text-muted">{{ $barber->specialty ?: 'No specialty set' }}</td>
                            <td class="px-4 py-4 text-xs leading-5 text-muted">
                                @if ($schedule->isEmpty())
                                    <span class="text-ink">No working days</span>
                                @else
                                    <p class="whitespace-nowrap font-semibold text-ink">{{ $openDays }}</p>
                                    <p class="mt-0.5">{{ substr((string) $first?->start_time, 0, 5) }}–{{ substr((string) $last?->end_time, 0, 5) }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 font-semibold">{{ rtrim(rtrim(number_format((float) $barber->commission_rate, 2), '0'), '.') }}%</td>
                            <td class="px-4 py-4 text-xs text-muted">{{ number_format($barber->appointments_count) }}</td>
                            <td class="px-4 py-4">
                                <x-badge :status="$barber->is_active ? 'active' : 'inactive'">
                                    {{ $barber->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="py-4 pl-4">
                                <div class="flex items-center justify-end gap-2">
                                    <x-btn :href="route('admin.barbers.edit', $barber)" variant="secondary" size="sm">Edit</x-btn>

                                    <form method="POST" action="{{ route('admin.barbers.toggle', $barber) }}" onsubmit="return confirm('{{ $barber->is_active ? 'Deactivate' : 'Activate' }} {{ $barber->user->name }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <x-btn type="submit" variant="ghost" size="sm">
                                            {{ $barber->is_active ? 'Deactivate' : 'Activate' }}
                                        </x-btn>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-14 text-center">
                                <p class="font-display text-3xl">NO BARBERS FOUND</p>
                                <p class="mt-2 text-xs text-muted">Clear the filters or add the first barber.</p>
                                <x-btn :href="route('admin.barbers.create')" variant="secondary" size="sm" class="mt-4">Add a barber</x-btn>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($barbers->hasPages())
            <div class="mt-6 border-t border-line pt-5">{{ $barbers->links() }}</div>
        @endif
    </section>
</x-layouts.admin>
