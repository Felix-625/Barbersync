<x-layouts.admin :title="$title" :subtitle="$description">
    <x-slot name="actions">
        <x-btn :href="route('admin.dashboard')" variant="secondary" size="sm">Back to dashboard</x-btn>
    </x-slot>

    <div class="grid gap-4 xl:grid-cols-[1.4fr_1fr]">
        <section class="card p-6 lg:p-8">
            <p class="label">Module</p>
            <h2 class="mt-2 font-display text-4xl leading-[0.92]">{{ strtoupper($module) }}</h2>

            <p class="mt-4 max-w-xl text-sm leading-6 text-muted">
                This screen is scheduled for Phase {{ $phase }} of the build. The route, menu entry and role access are in place so the navigation is complete today.
            </p>

            @isset($query)
                @if ($query !== '')
                    <p class="mt-4 rounded-xl border border-line bg-paper px-4 py-3 text-xs text-muted">
                        Search term: <span class="font-semibold text-ink">{{ $query }}</span>
                    </p>
                @endif
            @endisset

            <ul class="mt-7 space-y-3 border-t border-line pt-6">
                @foreach ($features as $feature)
                    <li class="flex gap-3 text-xs leading-6 text-ink">
                        <span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full bg-ink"></span>
                        {{ $feature }}
                    </li>
                @endforeach
            </ul>
        </section>

        <aside class="rounded-2xl bg-ivory p-6 lg:p-8">
            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink/45">Build status</p>
            <p class="mt-4 font-display text-7xl leading-none">P{{ $phase }}</p>
            <p class="mt-3 text-xs leading-6 text-ink/60">
                The data, validation and interactions for this module arrive in Phase {{ $phase }}. Until then this page keeps the route map honest without exposing controls that cannot work yet.
            </p>
        </aside>
    </div>
</x-layouts.admin>
