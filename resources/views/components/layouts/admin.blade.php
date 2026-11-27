@props([
    'title' => 'Dashboard',
    'subtitle' => null,
])

@php
    $adminNav = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => ['admin.dashboard', 'dashboard'], 'roles' => ['admin', 'staff']],
        ['label' => 'Appointments', 'route' => 'admin.appointments.index', 'active' => 'admin.appointments.*', 'roles' => ['admin', 'staff', 'barber']],
        ['label' => 'Barbers', 'route' => 'admin.barbers.index', 'active' => 'admin.barbers.*', 'roles' => ['admin']],
        ['label' => 'Services', 'route' => 'admin.services.index', 'active' => 'admin.services.*', 'roles' => ['admin']],
        ['label' => 'Customers', 'route' => 'admin.customers.index', 'active' => 'admin.customers.*', 'roles' => ['admin', 'staff']],
        ['label' => 'Payments', 'route' => 'admin.payments.index', 'active' => 'admin.payments.*', 'roles' => ['admin', 'staff']],
        ['label' => 'Inventory', 'route' => 'admin.products.index', 'active' => 'admin.products.*', 'roles' => ['admin', 'staff']],
        ['label' => 'Reports', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'roles' => ['admin']],
        ['label' => 'Users & Roles', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'roles' => ['admin']],
        ['label' => 'Settings', 'route' => 'admin.settings.index', 'active' => 'admin.settings.*', 'roles' => ['admin']],
        ['label' => 'Audit Logs', 'route' => 'admin.audit-logs.index', 'active' => 'admin.audit-logs.*', 'roles' => ['admin']],
    ];

    $user = auth()->user();
    $displayName = $user?->name ?? 'Shop Owner';
    $roleLabel = $user?->role?->label() ?? 'Owner';
    $roleValue = $user?->role?->value;

    $visibleNav = array_values(array_filter(
        $adminNav,
        fn (array $item) => $roleValue === null || in_array($roleValue, $item['roles'], true),
    ));

    $homeHref = $user ? route($user->homeRoute()) : route('home');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} — BarberSync</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="min-h-screen bg-paper" x-data="{ sidebarOpen: false }">
        <div
            x-cloak
            x-show="sidebarOpen"
            x-transition.opacity
            class="fixed inset-0 z-40 bg-ink/50 lg:hidden"
            @click="sidebarOpen = false"
        ></div>

        <aside
            x-cloak
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-60 flex-col bg-ink px-4 py-7 text-white transition-transform duration-200 lg:translate-x-0"
        >
            <div class="px-3">
                <a href="{{ $homeHref }}" aria-label="BarberSync dashboard">
                    <x-logo variant="light" />
                </a>
            </div>

            <nav class="mt-10 space-y-1" aria-label="Admin navigation">
                @foreach ($visibleNav as $item)
                    @php
                        $isActive = request()->routeIs($item['active']);
                        $href = Route::has($item['route']) ? route($item['route']) : '#';
                    @endphp
                    <a
                        href="{{ $href }}"
                        @class([
                            'flex items-center gap-3 rounded-full px-4 py-2.5 text-[11px] font-medium transition',
                            'bg-ivory text-ink' => $isActive,
                            'text-white/65 hover:bg-white/5 hover:text-white' => ! $isActive,
                        ])
                    >
                        <span @class([
                            'h-1.5 w-1.5 rounded-full',
                            'bg-ink' => $isActive,
                            'bg-white/35' => ! $isActive,
                        ])></span>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto rounded-xl border border-white/20 p-3">
                <div class="flex items-center gap-3">
                    <x-avatar :name="$displayName" size="md" />
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold">{{ $displayName }}</p>
                        <p class="mt-0.5 text-[10px] uppercase tracking-[0.12em] text-white/45">{{ $roleLabel }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="text-[11px] text-white/60 transition hover:text-white">Logout</button>
                </form>
            </div>
        </aside>

        <div class="lg:pl-60">
            <div class="flex h-16 items-center justify-between border-b border-line bg-white px-4 lg:hidden">
                <a href="{{ $homeHref }}">
                    <x-logo />
                </a>
                <button
                    type="button"
                    class="grid h-10 w-10 place-items-center rounded-full border border-line"
                    @click="sidebarOpen = true"
                    aria-label="Open menu"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
            </div>

            <main class="mx-auto w-full max-w-[1440px] px-4 py-8 sm:px-6 lg:px-10 lg:py-9 xl:px-12">
                @if (session('success') || session('error'))
                    <div class="mb-6 rounded-xl border px-4 py-3 text-sm {{ session('error') ? 'border-red-200 bg-red-50 text-red-700' : 'border-line bg-ivory text-ink' }}">
                        {{ session('error') ?? session('success') }}
                    </div>
                @endif

                <header class="flex flex-col gap-6 xl:flex-row xl:items-start xl:justify-between">
                    <div>
                        <h1 class="page-title">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="mt-4 text-xs leading-5 text-muted">{{ $subtitle }}</p>
                        @endif
                    </div>

                    <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center xl:w-auto xl:justify-end">
                        @if (auth()->user()?->hasRole('admin', 'staff'))
                            <form method="GET" action="{{ route('admin.search.index') }}" class="relative w-full sm:w-72">
                                <label for="global-search" class="sr-only">Search customers or bookings</label>
                                <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" />
                                    <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                                </svg>
                                <input
                                    id="global-search"
                                    name="q"
                                    type="search"
                                    value="{{ request()->routeIs('admin.search.*') ? request('q') : '' }}"
                                    placeholder="Search customers or bookings"
                                    class="field h-11 pl-10"
                                >
                            </form>
                        @endif

                        @isset($actions)
                            <div class="flex flex-wrap items-center gap-2 xl:justify-end">{{ $actions }}</div>
                        @endisset
                    </div>
                </header>

                <div class="mt-8">
                    {{ $slot }}
                </div>
            </main>
        </div>

        @stack('scripts')
    </body>
</html>
