<x-layouts.admin
    title="SETTINGS"
    subtitle="Opening hours, slot length and the booking rules used by the public site and the front desk."
>
    <x-slot name="actions">
        <x-btn :href="route('admin.users.index')" variant="secondary" size="sm">Users &amp; roles</x-btn>
    </x-slot>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-4 xl:grid-cols-[1.35fr_1fr]">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <section class="card p-6 lg:p-8">
                <p class="label">Shop</p>
                <h2 class="mt-2 text-3xl">THE BASICS</h2>

                <x-form-errors class="mt-5" />

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-input-label for="shop_name" value="Shop name" />
                        <input id="shop_name" name="shop_name" type="text" value="{{ old('shop_name', $values['shop_name']) }}" required maxlength="100" class="field">
                        <p class="mt-1.5 text-[11px] leading-5 text-muted">Shown in the customer header and on receipts.</p>
                        <x-input-error :messages="$errors->get('shop_name')" />
                    </div>

                    <div>
                        <x-input-label for="open_time" value="Opening time" />
                        <input id="open_time" name="open_time" type="time" value="{{ old('open_time', $values['open_time']) }}" required class="field">
                        <x-input-error :messages="$errors->get('open_time')" />
                    </div>

                    <div>
                        <x-input-label for="close_time" value="Closing time" />
                        <input id="close_time" name="close_time" type="time" value="{{ old('close_time', $values['close_time']) }}" required class="field">
                        <x-input-error :messages="$errors->get('close_time')" />
                    </div>
                </div>
            </section>

            <section class="card p-6 lg:p-8">
                <p class="label">Booking rules</p>
                <h2 class="mt-2 text-3xl">HOW SLOTS WORK</h2>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-input-label for="slot_minutes" value="Slot length (minutes)" />
                        <input id="slot_minutes" name="slot_minutes" type="number" min="5" max="120" step="5" value="{{ old('slot_minutes', $values['slot_minutes']) }}" required class="field">
                        <p class="mt-1.5 text-[11px] leading-5 text-muted">The grid step used when availability is generated.</p>
                        <x-input-error :messages="$errors->get('slot_minutes')" />
                    </div>

                    <div>
                        <x-input-label for="cancel_cutoff_hours" value="Cancellation cut-off (hours)" />
                        <input id="cancel_cutoff_hours" name="cancel_cutoff_hours" type="number" min="0" max="72" step="1" value="{{ old('cancel_cutoff_hours', $values['cancel_cutoff_hours']) }}" required class="field">
                        <p class="mt-1.5 text-[11px] leading-5 text-muted">Customers cannot cancel inside this window.</p>
                        <x-input-error :messages="$errors->get('cancel_cutoff_hours')" />
                    </div>

                    <div class="sm:col-span-2">
                        <input type="hidden" name="auto_confirm" value="0">
                        <label for="auto_confirm" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-paper px-4 py-3">
                            <input id="auto_confirm" name="auto_confirm" type="checkbox" value="1" @checked(old('auto_confirm', $values['auto_confirm'])) class="mt-0.5 h-4 w-4 rounded border-line text-ink focus:ring-ink/20">
                            <span>
                                <span class="block text-xs font-semibold">Auto-confirm online bookings</span>
                                <span class="mt-0.5 block text-[11px] leading-5 text-muted">When off, online bookings arrive as pending and the desk confirms them.</span>
                            </span>
                        </label>
                        <x-input-error :messages="$errors->get('auto_confirm')" />
                    </div>
                </div>
            </section>
        </div>

        <aside class="space-y-4">
            <section class="rounded-2xl bg-ink p-6 text-white lg:p-8">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-white/45">Shop timezone</p>
                <p class="mt-4 font-display text-5xl leading-none">MANILA</p>
                <p class="mt-3 text-xs leading-6 text-white/60">
                    All appointment dates and times are stored in <span class="text-white">Asia/Manila</span>. Receipt numbers use the same trading day.
                </p>
            </section>

            <section class="card p-6">
                <p class="label">Current hours</p>
                <p class="mt-3 font-display text-4xl leading-none">{{ old('open_time', $values['open_time']) }}–{{ old('close_time', $values['close_time']) }}</p>
                <p class="mt-2 text-[11px] leading-5 text-muted">Monday to Saturday by default. A barber only receives bookings inside their own saved shift and outside their breaks.</p>

                <div class="mt-6 space-y-3">
                    <x-btn type="submit" class="w-full">Save settings</x-btn>
                    <x-btn :href="route('admin.dashboard')" variant="ghost" size="sm" class="w-full">Back to dashboard</x-btn>
                </div>
            </section>
        </aside>
    </form>
</x-layouts.admin>
