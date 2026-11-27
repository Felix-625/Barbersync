@php
    $isEdit = $user->exists;
    $isSelf = $isEdit && $user->id === auth()->id();
    $lockRole = $isPrimaryOwner || $isSelf;
    $currentRole = old('role', $user->role?->value ?? 'staff');
@endphp

<x-layouts.admin
    :title="$isEdit ? 'EDIT ACCOUNT' : 'NEW TEAM ACCOUNT'"
    :subtitle="$isEdit ? 'Update the sign-in details, role and access for this team member.' : 'Create an owner or receptionist account. Barbers are created on the Barbers screen so their schedule is saved at the same time.'"
>
    <x-slot name="actions">
        <x-btn :href="route('admin.users.index')" variant="secondary" size="sm">Back to users</x-btn>
    </x-slot>

    <form
        method="POST"
        action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}"
        class="grid gap-4 xl:grid-cols-[1.35fr_1fr]"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <section class="card p-6 lg:p-8">
            <p class="label">Account details</p>
            <h2 class="mt-2 text-3xl">WHO IS SIGNING IN</h2>

            <x-form-errors class="mt-5" />

            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="name" value="Full name" />
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" class="field" autofocus>
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="email" value="Email address" />
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="field">
                    <x-input-error :messages="$errors->get('email')" />
                </div>

                <div>
                    <x-input-label for="phone" value="Mobile number" />
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" placeholder="0917 123 4567" maxlength="20" class="field">
                    <x-input-error :messages="$errors->get('phone')" />
                </div>

                <div>
                    <x-input-label for="password" value="{{ $isEdit ? 'New password (optional)' : 'Temporary password' }}" />
                    <input id="password" name="password" type="password" @required(! $isEdit) class="field" autocomplete="new-password">
                    <p class="mt-1.5 text-[11px] leading-5 text-muted">{{ $isEdit ? 'Leave blank to keep the current password.' : 'At least 8 characters. Share it after saving.' }}</p>
                    <x-input-error :messages="$errors->get('password')" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" value="Confirm password" />
                    <input id="password_confirmation" name="password_confirmation" type="password" @required(! $isEdit) class="field" autocomplete="new-password">
                </div>
            </div>
        </section>

        <aside class="space-y-4">
            <section class="card p-6 lg:p-8">
                <p class="label">Role &amp; access</p>
                <h2 class="mt-2 text-2xl">WHAT THEY CAN REACH</h2>

                <div class="mt-6 space-y-5">
                    <div>
                        <x-input-label for="role" value="Role" />

                        @if ($lockRole)
                            <input type="hidden" name="role" value="{{ $currentRole }}">
                            <div class="rounded-xl border border-line bg-paper px-4 py-3">
                                <p class="text-sm font-semibold">{{ $currentRole === 'admin' ? 'Owner' : 'Receptionist' }}</p>
                                <p class="mt-1 text-[11px] leading-5 text-muted">
                                    {{ $isPrimaryOwner ? 'The shop owner account is protected from role changes.' : 'You cannot change your own role.' }}
                                </p>
                            </div>
                        @else
                            <select id="role" name="role" class="field">
                                <option value="staff" @selected($currentRole === 'staff')>Receptionist — dashboard, appointments, customers, payments, inventory</option>
                                <option value="admin" @selected($currentRole === 'admin')>Owner — full access, including reports and settings</option>
                            </select>
                        @endif
                        <x-input-error :messages="$errors->get('role')" />
                    </div>

                    <input type="hidden" name="is_active" value="0">
                    <label for="is_active" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-paper px-4 py-3">
                        <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $user->is_active ?? true)) @disabled($isPrimaryOwner) class="mt-0.5 h-4 w-4 rounded border-line text-ink focus:ring-ink/20">
                        <span>
                            <span class="block text-xs font-semibold">Account can sign in</span>
                            <span class="mt-0.5 block text-[11px] leading-5 text-muted">
                                {{ $isPrimaryOwner ? 'The shop owner account must stay active.' : 'Inactive accounts are blocked at sign-in.' }}
                            </span>
                        </span>
                    </label>
                    @if ($isPrimaryOwner)
                        <input type="hidden" name="is_active" value="1">
                    @endif
                    <x-input-error :messages="$errors->get('is_active')" />
                </div>
            </section>

            <section class="rounded-2xl bg-ivory p-6">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink/45">Access summary</p>
                <ul class="mt-4 space-y-2 text-[11px] leading-5 text-ink/65">
                    <li>Owners can open every screen and change settings.</li>
                    <li>Receptionists run the desk but cannot manage users, barbers or settings.</li>
                    <li>Barbers only see the appointments screen, scoped to their own column.</li>
                </ul>
            </section>

            <div class="flex flex-col gap-3">
                <x-btn type="submit" class="w-full">{{ $isEdit ? 'Save account' : 'Create account' }}</x-btn>
                <x-btn :href="route('admin.users.index')" variant="ghost" size="sm" class="w-full">Cancel</x-btn>
            </div>
        </aside>
    </form>
</x-layouts.admin>
