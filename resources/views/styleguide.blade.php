<x-layouts.admin
    title="STYLE GUIDE"
    subtitle="BarberSync management and appointment system · design tokens and components"
>
    <x-slot name="actions">
        <x-btn :href="route('login')" variant="secondary" size="sm">View auth layout</x-btn>
        <x-btn :href="route('services.index')" variant="primary" size="sm">View customer site</x-btn>
    </x-slot>

    <div class="space-y-6">
        <section class="card p-6 lg:p-8">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="label">01 · Colour palette</p>
                    <h2 class="mt-2 text-4xl">THE FOUNDATION</h2>
                </div>
                <p class="max-w-md text-xs leading-5 text-muted">
                    Tokens live once in <code class="rounded bg-paper px-1.5 py-0.5 text-[10px]">resources/css/app.css</code>. Change them there and every screen follows.
                </p>
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['White', '#FFFFFF', 'bg-white text-ink', 'Cards and paper surfaces'],
                    ['Black', '#000000', 'bg-ink text-white', 'Ink, sidebar, primary actions'],
                    ['Ivory', '#E6E2D1', 'bg-ivory text-ink', 'Active nav, highlights, receipt panel'],
                    ['Paper', '#EDEDED', 'bg-paper text-ink', 'Page background and fields'],
                ] as [$name, $hex, $classes, $use])
                    <div class="flex min-h-[160px] flex-col justify-between rounded-2xl border border-line p-5 {{ $classes }}">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em]">{{ $name }}</p>
                        <div>
                            <p class="font-display text-3xl leading-none">{{ $hex }}</p>
                            <p class="mt-2 text-[11px] opacity-60">{{ $use }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="flex items-center gap-4 rounded-xl border border-line bg-white p-4">
                    <span class="h-10 w-10 rounded-full bg-line"></span>
                    <div>
                        <p class="label">Line</p>
                        <p class="mt-1 font-mono text-xs">#E3E0D0</p>
                    </div>
                </div>
                <div class="flex items-center gap-4 rounded-xl border border-line bg-white p-4">
                    <span class="h-10 w-10 rounded-full bg-muted"></span>
                    <div>
                        <p class="label">Muted</p>
                        <p class="mt-1 font-mono text-xs">#7A7A7A</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <div class="card p-6 lg:p-8">
                <p class="label">02 · Typography</p>
                <h2 class="mt-2 text-4xl">ANTON DISPLAY</h2>
                <p class="mt-4 max-w-md text-sm leading-7 text-muted">
                    Anton carries every headline in tight, uppercase blocks. Montserrat keeps body copy, labels and controls quiet and legible.
                </p>
                <div class="mt-7 space-y-4 border-t border-line pt-6">
                    <p class="font-display text-6xl leading-[0.82]">BOOK YOUR CHAIR.</p>
                    <p class="text-sm leading-6">Body copy — real-time availability, clear pricing, and a chair that is ready when you are.</p>
                    <p class="label">Small label · 11px · 0.18em tracking</p>
                </div>
            </div>

            <div class="card p-6 lg:p-8">
                <p class="label">03 · Shapes & surfaces</p>
                <h2 class="mt-2 text-4xl">SOFT BUT SHARP</h2>
                <div class="mt-6 space-y-3">
                    <div class="rounded-2xl border border-line bg-paper p-5">
                        <p class="label">Input field</p>
                        <input class="field mt-2" value="Low fade, scissor cut on top">
                    </div>
                    <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-ink p-5">
                        <span class="h-3 w-24 rounded-full bg-ivory"></span>
                        <span class="h-3 w-16 rounded-full bg-white/35"></span>
                        <span class="h-3 w-10 rounded-full bg-white/15"></span>
                        <span class="ml-auto text-[10px] uppercase tracking-[0.18em] text-white/40">Pill geometry</span>
                    </div>
                    <div class="rounded-xl border border-line bg-white p-4 text-xs text-muted">
                        Cards use 16px–20px radii. Inputs use 12px. Buttons are always fully rounded.
                    </div>
                </div>
            </div>
        </section>

        <section class="card p-6 lg:p-8">
            <p class="label">04 · Buttons</p>
            <h2 class="mt-2 text-4xl">ACTIONS</h2>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-btn variant="primary">Primary action</x-btn>
                <x-btn variant="secondary">Secondary</x-btn>
                <x-btn variant="ivory">Ivory action</x-btn>
                <x-btn variant="ghost">Ghost</x-btn>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-btn variant="primary" size="sm">Small</x-btn>
                <x-btn variant="secondary" size="sm">Small outline</x-btn>
                <x-btn variant="primary" size="lg">Large action</x-btn>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
            <div class="card p-6 lg:p-8">
                <p class="label">05 · Status badges</p>
                <h2 class="mt-2 text-4xl">AT A GLANCE</h2>

                <div class="mt-6 flex flex-wrap items-center gap-2">
                    @foreach (['pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show'] as $status)
                        <x-badge :status="$status" />
                    @endforeach
                </div>

                <div class="mt-7 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-line p-4">
                        <p class="label">Pending</p>
                        <p class="mt-2 text-xs text-muted">Grey fill</p>
                    </div>
                    <div class="rounded-xl border border-line p-4">
                        <p class="label">Confirmed</p>
                        <p class="mt-2 text-xs text-muted">White + outline</p>
                    </div>
                    <div class="rounded-xl border border-line p-4">
                        <p class="label">Completed</p>
                        <p class="mt-2 text-xs text-muted">Black fill</p>
                    </div>
                </div>
            </div>

            <div class="card p-6 lg:p-8">
                <p class="label">06 · Avatars</p>
                <h2 class="mt-2 text-4xl">PEOPLE</h2>
                <div class="mt-6 flex flex-wrap items-end gap-4">
                    <x-avatar name="Shop Owner" size="sm" />
                    <x-avatar name="Mark" />
                    <x-avatar name="Juan Santos" size="lg" />
                    <x-avatar name="R. Dela Cruz" size="xl" />
                </div>
                <p class="mt-5 text-xs leading-5 text-muted">Ivory circles with black initials. Sizes step from 28px to 80px.</p>
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-4">
            <x-stat-card label="Today's appointments" value="18" meta="12 completed · 6 remaining" />
            <x-stat-card label="Pending bookings" value="5" meta="Awaiting confirmation" />
            <x-stat-card label="Today's income" value="₱4,250" meta="+12% vs. last Friday" :dark="true" />
            <x-stat-card label="Barbers on duty" value="3 / 3" meta="Mark · Leo · Ryan" />
        </section>

        <section class="card p-6 lg:p-8">
            <p class="label">07 · Form controls</p>
            <h2 class="mt-2 text-4xl">QUIET INPUTS</h2>

            <div class="mt-6 grid gap-5 md:grid-cols-2">
                <div>
                    <label class="label mb-2 block" for="style-name">Text field</label>
                    <input id="style-name" class="field" placeholder="Customer name">
                </div>
                <div>
                    <label class="label mb-2 block" for="style-service">Select</label>
                    <select id="style-service" class="field">
                        <option>Regular Haircut · ₱150</option>
                        <option>Beard Trim · ₱80</option>
                        <option>Hair + Beard · ₱230</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="label mb-2 block" for="style-notes">Notes</label>
                    <textarea id="style-notes" class="field min-h-24" placeholder="Low fade, scissor cut on top"></textarea>
                </div>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                @foreach (['Cash', 'GCash', 'Card'] as $method)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-white px-4 py-3 text-sm">
                        <input type="radio" name="style_payment" class="accent-ink" @checked($loop->first)>
                        {{ $method }}
                    </label>
                @endforeach
            </div>
        </section>

        <section class="grid gap-6 xl:grid-cols-[1fr_0.7fr]">
            <div class="card p-6 lg:p-8">
                <p class="label">08 · Layouts</p>
                <h2 class="mt-2 text-4xl">THREE DOORS IN</h2>
                <div class="mt-6 grid gap-3 md:grid-cols-3">
                    <a href="{{ route('login') }}" class="rounded-xl border border-line p-5 transition hover:border-ink">
                        <p class="font-display text-3xl">AUTH</p>
                        <p class="mt-2 text-xs leading-5 text-muted">Split black / paper panel with the form card on the right.</p>
                    </a>
                    <div class="rounded-xl border border-line p-5">
                        <p class="font-display text-3xl">CUSTOMER</p>
                        <p class="mt-2 text-xs leading-5 text-muted">White top bar, underlined navigation, initials avatar and Logout pill.</p>
                    </div>
                    <div class="rounded-xl border border-ink p-5">
                        <p class="font-display text-3xl">ADMIN</p>
                        <p class="mt-2 text-xs leading-5 text-muted">Black sidebar with dot-marked navigation and a bottom user card.</p>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-ink p-7 text-white">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/50">Booking summary</p>
                <p class="mt-5 font-display text-5xl">₱150</p>
                <p class="mt-3 text-xs leading-5 text-white/55">Sticky black summary card, ivory confirm button, live totals.</p>
                <x-btn variant="ivory" class="mt-6 w-full">CONFIRM BOOKING</x-btn>
            </div>
        </section>
    </div>
</x-layouts.admin>
