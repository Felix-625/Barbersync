@php
    $isEdit = $barber->exists;
    $orderedDays = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];
    $initialBreaks = old('breaks', $breakRows);
@endphp

<x-layouts.admin
    :title="$isEdit ? 'EDIT BARBER' : 'NEW BARBER'"
    :subtitle="$isEdit ? 'Update the account, shift pattern and breaks. Past appointments and receipts stay untouched.' : 'Create the sign-in account, chair profile and first weekly shift in one place.'"
>
    <x-slot name="actions">
        <x-btn :href="route('admin.barbers.index')" variant="secondary" size="sm">Back to barbers</x-btn>
    </x-slot>

    <form
        method="POST"
        action="{{ $isEdit ? route('admin.barbers.update', $barber) : route('admin.barbers.store') }}"
        class="space-y-4"
        x-data="{ breaks: @js($initialBreaks) }"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-form-errors />

        <div class="grid gap-4 xl:grid-cols-[1.35fr_1fr]">
            <section class="card p-6 lg:p-8">
                <p class="label">Account</p>
                <h2 class="mt-2 text-3xl">THE PERSON IN THE CHAIR</h2>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-input-label for="name" value="Full name" />
                        <input id="name" name="name" type="text" value="{{ old('name', $barber->user?->name) }}" required maxlength="255" class="field" autofocus>
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="email" value="Email address" />
                        <input id="email" name="email" type="email" value="{{ old('email', $barber->user?->email) }}" required maxlength="255" class="field">
                        <x-input-error :messages="$errors->get('email')" />
                    </div>

                    <div>
                        <x-input-label for="phone" value="Mobile number" />
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $barber->user?->phone) }}" placeholder="0917 123 4567" maxlength="20" class="field">
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>

                    <div>
                        <x-input-label for="specialty" value="Specialty" />
                        <input id="specialty" name="specialty" type="text" value="{{ old('specialty', $barber->specialty) }}" maxlength="255" placeholder="Fades, beard, color…" class="field">
                        <x-input-error :messages="$errors->get('specialty')" />
                    </div>

                    <div>
                        <x-input-label for="password" value="{{ $isEdit ? 'New password (optional)' : 'Temporary password' }}" />
                        <input id="password" name="password" type="password" @required(! $isEdit) class="field" autocomplete="new-password">
                        <p class="mt-1.5 text-[11px] leading-5 text-muted">{{ $isEdit ? 'Leave blank to keep the current password.' : 'At least 8 characters. Share it with the barber after saving.' }}</p>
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
                    <p class="label">Chair settings</p>
                    <h2 class="mt-2 text-2xl">COMMISSION &amp; ACCESS</h2>

                    <div class="mt-6 space-y-5">
                        <div>
                            <x-input-label for="commission_rate" value="Commission rate (%)" />
                            <input id="commission_rate" name="commission_rate" type="number" min="0" max="100" step="0.01" value="{{ old('commission_rate', $barber->commission_rate ?? 40) }}" required class="field">
                            <p class="mt-1.5 text-[11px] leading-5 text-muted">Applied to the service total when a payment is recorded.</p>
                            <x-input-error :messages="$errors->get('commission_rate')" />
                        </div>

                        <input type="hidden" name="is_active" value="0">
                        <label for="is_active" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-paper px-4 py-3">
                            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $barber->is_active ?? true)) class="mt-0.5 h-4 w-4 rounded border-line text-ink focus:ring-ink/20">
                            <span>
                                <span class="block text-xs font-semibold">Active and accepting bookings</span>
                                <span class="mt-0.5 block text-[11px] leading-5 text-muted">Inactive barbers cannot sign in and are hidden from new bookings.</span>
                            </span>
                        </label>
                        <x-input-error :messages="$errors->get('is_active')" />
                    </div>
                </section>

                <section class="rounded-2xl bg-ink p-6 text-white lg:p-8">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-white/45">Booking rule</p>
                    <p class="mt-4 text-xs leading-6 text-white/65">
                        A barber can only be booked inside a saved shift and outside a saved break. Changes here affect future availability only.
                    </p>
                </section>
            </aside>
        </div>

        <section class="card p-6 lg:p-8">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="label">Weekly shift</p>
                    <h2 class="mt-2 text-3xl">WORKING DAYS</h2>
                </div>
                <p class="text-[11px] leading-5 text-muted">Tick the days this barber works, then set the start and end times.</p>
            </div>

            <x-input-error :messages="$errors->get('schedules')" class="mt-3" />

            <div class="mt-6 space-y-2">
                @foreach ($orderedDays as $day => $dayLabel)
                    @php
                        $row = $scheduleRows[$day] ?? ['enabled' => false, 'start_time' => '09:00', 'end_time' => '19:00'];
                        $enabled = old("schedules.$day.enabled", $row['enabled']);
                    @endphp
                    <div class="grid items-center gap-3 rounded-xl border border-line px-4 py-3 sm:grid-cols-[170px_1fr_1fr]" x-data="{ on: @js((bool) $enabled) }">
                        <div>
                            <input type="hidden" name="schedules[{{ $day }}][enabled]" value="0">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="checkbox" name="schedules[{{ $day }}][enabled]" value="1" x-model="on" @checked((bool) $enabled) class="h-4 w-4 rounded border-line text-ink focus:ring-ink/20">
                                <span class="text-xs font-semibold">{{ $dayLabel }}</span>
                            </label>
                        </div>

                        <div>
                            <label for="start-{{ $day }}" class="sr-only">{{ $dayLabel }} start time</label>
                            <input id="start-{{ $day }}" name="schedules[{{ $day }}][start_time]" type="time" value="{{ old("schedules.$day.start_time", $row['start_time']) }}" class="field" :disabled="! on">
                            <x-input-error :messages="$errors->get('schedules.'.$day.'.start_time')" />
                        </div>

                        <div>
                            <label for="end-{{ $day }}" class="sr-only">{{ $dayLabel }} end time</label>
                            <input id="end-{{ $day }}" name="schedules[{{ $day }}][end_time]" type="time" value="{{ old("schedules.$day.end_time", $row['end_time']) }}" class="field" :disabled="! on">
                            <x-input-error :messages="$errors->get('schedules.'.$day.'.end_time')" />
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card p-6 lg:p-8">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="label">Breaks</p>
                    <h2 class="mt-2 text-3xl">TIME OFF THE CHAIR</h2>
                </div>
                <x-btn type="button" variant="secondary" size="sm" x-on:click="breaks.push({ day_of_week: '1', start_time: '10:00', end_time: '11:00' })">
                    Add break
                </x-btn>
            </div>

            <p class="mt-3 text-[11px] leading-5 text-muted">Breaks repeat weekly and must sit inside that day's shift. They block new bookings without affecting past appointments.</p>

            <div class="mt-5 space-y-3">
                <template x-for="(row, index) in breaks" :key="index">
                    <div class="grid items-start gap-3 rounded-xl border border-line bg-paper px-4 py-3 sm:grid-cols-[1.2fr_1fr_1fr_auto]">
                        <div>
                            <label class="label mb-2 block">Day</label>
                            <select :name="`breaks[${index}][day_of_week]`" x-model="row.day_of_week" class="field">
                                @foreach ($orderedDays as $day => $dayLabel)
                                    <option value="{{ $day }}">{{ $dayLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="label mb-2 block">Start</label>
                            <input type="time" :name="`breaks[${index}][start_time]`" x-model="row.start_time" class="field">
                        </div>

                        <div>
                            <label class="label mb-2 block">End</label>
                            <input type="time" :name="`breaks[${index}][end_time]`" x-model="row.end_time" class="field">
                        </div>

                        <div class="pt-0 sm:pt-7">
                            <x-btn type="button" variant="ghost" size="sm" x-on:click="breaks.splice(index, 1)">Remove</x-btn>
                        </div>
                    </div>
                </template>

                <div x-show="breaks.length === 0" class="rounded-xl border border-dashed border-line px-4 py-8 text-center">
                    <p class="text-xs font-semibold">No breaks yet</p>
                    <p class="mt-1 text-[11px] text-muted">Add one only when the barber steps away at a fixed time.</p>
                </div>
            </div>

            @foreach ($errors->get('breaks.*') as $messages)
                <x-input-error :messages="$messages" class="mt-2" />
            @endforeach
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-btn :href="route('admin.barbers.index')" variant="ghost">Cancel</x-btn>
            <x-btn type="submit">{{ $isEdit ? 'Save barber' : 'Create barber' }}</x-btn>
        </div>
    </form>
</x-layouts.admin>
