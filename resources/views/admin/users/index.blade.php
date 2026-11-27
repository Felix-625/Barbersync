@php
    $currentUserId = auth()->id();
@endphp

<x-layouts.admin
    title="USERS & ROLES"
    subtitle="Who can sign in and what they can reach. Barbers are created from the Barbers screen; customers use public registration."
>
    <x-slot name="actions">
        <x-btn :href="route('admin.users.create')" size="sm">New team account</x-btn>
        <x-btn :href="route('admin.barbers.index')" variant="secondary" size="sm">Manage barbers</x-btn>
    </x-slot>

    <div class="grid gap-4 md:grid-cols-3">
        <x-stat-card label="Owners" :value="number_format($ownerCount)" meta="Full access to every screen" />
        <x-stat-card label="Receptionists" :value="number_format($staffCount)" meta="Front desk and daily operations" />
        <x-stat-card label="Barbers" :value="number_format($barberCount)" dark meta="Own appointments column only" />
    </div>

    <section class="card mt-4 p-5 lg:p-6">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="user-search" class="label mb-2 block">Search</label>
                <input id="user-search" name="q" type="search" value="{{ $search }}" placeholder="Name, email or mobile number" class="field">
            </div>

            <div class="sm:w-48">
                <label for="user-role" class="label mb-2 block">Role</label>
                <select id="user-role" name="role" class="field">
                    <option value="">All team roles</option>
                    <option value="admin" @selected($role === 'admin')>Owner</option>
                    <option value="staff" @selected($role === 'staff')>Receptionist</option>
                    <option value="barber" @selected($role === 'barber')>Barber</option>
                </select>
            </div>

            <div class="flex gap-2">
                <x-btn type="submit" size="sm">Filter</x-btn>
                @if ($search !== '' || $role !== '')
                    <x-btn :href="route('admin.users.index')" variant="ghost" size="sm">Clear</x-btn>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="mt-2 w-full min-w-[840px] border-separate border-spacing-0 text-left">
                <thead>
                    <tr class="text-[10px] uppercase tracking-[0.16em] text-muted">
                        <th class="py-4 pr-4 font-semibold">Account</th>
                        <th class="px-4 py-4 font-semibold">Role</th>
                        <th class="px-4 py-4 font-semibold">Contact</th>
                        <th class="px-4 py-4 font-semibold">Account status</th>
                        <th class="py-4 pl-4 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $teamMember)
                        @php
                            $isBarber = $teamMember->isBarber();
                            $isProtected = $teamMember->id === $primaryOwnerId || $teamMember->id === $currentUserId;
                            $editRoute = $isBarber && $teamMember->barber
                                ? route('admin.barbers.edit', $teamMember->barber)
                                : route('admin.users.edit', $teamMember);
                        @endphp
                        <tr class="border-t border-line align-middle text-sm">
                            <td class="py-4 pr-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$teamMember->name" />
                                    <div class="min-w-0">
                                        <p class="font-semibold text-ink">{{ $teamMember->name }}</p>
                                        <p class="mt-0.5 truncate text-[11px] text-muted">{{ $teamMember->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <span class="rounded-full border border-line px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.1em] text-ink">
                                    {{ $teamMember->role->label() }}
                                </span>
                                @if ($teamMember->id === $primaryOwnerId)
                                    <p class="mt-1.5 text-[10px] uppercase tracking-[0.1em] text-muted">Protected owner</p>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-xs leading-5 text-muted">
                                <p>{{ $teamMember->phone ? \App\Support\Phone::format($teamMember->phone) : 'No mobile number' }}</p>
                                @if ($teamMember->barber)
                                    <p class="mt-0.5">{{ $teamMember->barber->specialty ?: 'Barber profile' }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <x-badge :status="$teamMember->is_active ? 'active' : 'inactive'">
                                    {{ $teamMember->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </td>
                            <td class="py-4 pl-4">
                                <div class="flex items-center justify-end gap-2">
                                    <x-btn :href="$editRoute" variant="secondary" size="sm">Edit</x-btn>

                                    @if ($isProtected)
                                        <span class="px-3 text-[10px] uppercase tracking-[0.1em] text-muted">Protected</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.toggle', $teamMember) }}" onsubmit="return confirm('{{ $teamMember->is_active ? 'Deactivate' : 'Activate' }} {{ $teamMember->name }}?')">
                                            @csrf
                                            @method('PATCH')
                                            <x-btn type="submit" variant="ghost" size="sm">
                                                {{ $teamMember->is_active ? 'Deactivate' : 'Activate' }}
                                            </x-btn>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-14 text-center">
                                <p class="font-display text-3xl">NO TEAM ACCOUNTS FOUND</p>
                                <p class="mt-2 text-xs text-muted">Clear the filters or add the first team account.</p>
                                <x-btn :href="route('admin.users.create')" variant="secondary" size="sm" class="mt-4">New team account</x-btn>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="mt-6 border-t border-line pt-5">{{ $users->links() }}</div>
        @endif
    </section>
</x-layouts.admin>
