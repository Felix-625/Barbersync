<x-layouts.admin
    :title="$service->exists ? 'EDIT SERVICE' : 'NEW SERVICE'"
    :subtitle="$service->exists ? 'Update the menu entry. Existing appointments keep the price that was locked in when they were booked.' : 'Add a service to the public menu and the walk-in picker.'"
>
    <x-slot name="actions">
        <x-btn :href="route('admin.services.index')" variant="secondary" size="sm">Back to services</x-btn>
    </x-slot>

    <form
        method="POST"
        action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}"
        class="grid gap-4 xl:grid-cols-[1.35fr_1fr]"
    >
        @csrf
        @if ($service->exists)
            @method('PUT')
        @endif

        <section class="card p-6 lg:p-8">
            <p class="label">Service details</p>
            <h2 class="mt-2 text-3xl">WHAT THE CUSTOMER SEES</h2>

            <x-form-errors class="mt-5" />

            <div class="mt-6 space-y-5">
                <div>
                    <x-input-label for="name" value="Service name" />
                    <input id="name" name="name" type="text" value="{{ old('name', $service->name) }}" required maxlength="100" class="field" autofocus>
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="description" value="Description" />
                    <textarea id="description" name="description" rows="4" maxlength="1000" class="field min-h-[112px] resize-y">{{ old('description', $service->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="price" value="Price (PHP)" />
                        <input id="price" name="price" type="number" min="0" max="99999.99" step="0.01" value="{{ old('price', $service->price) }}" required class="field">
                        <x-input-error :messages="$errors->get('price')" />
                    </div>

                    <div>
                        <x-input-label for="duration_minutes" value="Duration (minutes)" />
                        <input id="duration_minutes" name="duration_minutes" type="number" min="5" max="480" step="5" value="{{ old('duration_minutes', $service->duration_minutes) }}" required class="field">
                        <x-input-error :messages="$errors->get('duration_minutes')" />
                    </div>
                </div>

                <input type="hidden" name="is_active" value="0">
                <label for="is_active" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-paper px-4 py-3">
                    <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $service->is_active)) class="mt-0.5 h-4 w-4 rounded border-line text-ink focus:ring-ink/20">
                    <span>
                        <span class="block text-xs font-semibold">Available for booking</span>
                        <span class="mt-0.5 block text-[11px] leading-5 text-muted">Inactive services stay in past appointments but disappear from new bookings.</span>
                    </span>
                </label>
                <x-input-error :messages="$errors->get('is_active')" />
            </div>
        </section>

        <aside class="space-y-4">
            <section class="rounded-2xl bg-ink p-6 text-white lg:p-8">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-white/45">Preview</p>
                <div class="mt-6 rounded-2xl bg-white p-5 text-ink">
                    <p class="font-display text-4xl leading-[0.92]">{{ old('name', $service->name) ?: 'SERVICE NAME' }}</p>
                    <p class="mt-3 text-xs leading-5 text-muted">{{ \Illuminate\Support\Str::limit(old('description', $service->description) ?: 'A short description will appear here.', 120) }}</p>
                    <div class="mt-5 flex items-end justify-between gap-3 border-t border-line pt-4">
                        <p class="font-display text-3xl">{{\App\Support\Money::format(old('price', $service->price) ?: 0)}}</p>
                        <span class="rounded-full border border-line px-3 py-1 text-[10px] uppercase tracking-[0.1em] text-muted">
                            {{ old('duration_minutes', $service->duration_minutes) ?: 0 }} min
                        </span>
                    </div>
                </div>
                <p class="mt-4 text-[11px] leading-5 text-white/50">The price here is a guide. Each appointment stores its own copy of the price at booking time.</p>
            </section>

            <section class="card p-6">
                <div class="flex flex-col gap-3">
                    <x-btn type="submit" class="w-full">{{ $service->exists ? 'Save changes' : 'Create service' }}</x-btn>
                    <x-btn :href="route('admin.services.index')" variant="ghost" size="sm" class="w-full">Cancel</x-btn>
                </div>
            </section>
        </aside>
    </form>
</x-layouts.admin>
