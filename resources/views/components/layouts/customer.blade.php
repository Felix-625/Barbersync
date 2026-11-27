@props([
    'title' => null,
    'subtitle' => null,
])

@php
    $user = auth()->user();
    $isCustomer = $user?->isCustomer() ?? false;

    $customerNav = [
        ['label' => 'Home', 'route' => 'home', 'active' => 'home'],
        ['label' => 'Book Appointment', 'route' => 'booking.create', 'active' => 'booking.*'],
        ['label' => 'My Appointments', 'route' => 'customer.appointments.index', 'active' => 'customer.appointments.*', 'customers_only' => true],
        ['label' => 'Services', 'route' => 'services.index', 'active' => 'services.*'],
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.*', 'management_only' => true],
    ];

    $customerNav = array_values(array_filter($customerNav, function (array $item) use ($isCustomer) {
        if (($item['customers_only'] ?? false) && ! $isCustomer) {
            return false;
        }

        if (($item['management_only'] ?? false) && $isCustomer) {
            return false;
        }

        return true;
    }));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' — ' : '' }}BarberSync</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="min-h-screen bg-paper" x-data="{ mobileOpen: false }">
        <header class="sticky top-0 z-40 border-b border-line bg-white">
            <div class="mx-auto flex h-20 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
                <a href="{{ Route::has('home') ? route('home') : url('/') }}" class="shrink-0" aria-label="BarberSync home">
                    <x-logo />
                </a>

                <nav class="hidden items-center gap-9 md:flex" aria-label="Customer navigation">
                    @foreach ($customerNav as $item)
                        @php
                            $isActive = request()->routeIs($item['active']);
                            $href = Route::has($item['route']) ? route($item['route']) : '#';
                        @endphp
                        <a
                            href="{{ $href }}"
                            @class([
                                'border-b-2 pb-1 text-xs font-medium transition',
                                'border-ink text-ink' => $isActive,
                                'border-transparent text-muted hover:text-ink' => ! $isActive,
                            ])
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="hidden items-center gap-3 md:flex">
                    @auth
                        <a href="{{ route('profile.edit') }}" aria-label="My profile">
                            <x-avatar :name="$user->name" size="sm" />
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-btn variant="secondary" size="sm" type="submit">Logout</x-btn>
                        </form>
                    @else
                        <x-btn :href="route('login')" variant="secondary" size="sm">Sign in</x-btn>
                    @endauth
                </div>

                <button
                    type="button"
                    class="grid h-10 w-10 place-items-center rounded-full border border-line text-ink md:hidden"
                    @click="mobileOpen = ! mobileOpen"
                    :aria-expanded="mobileOpen"
                    aria-label="Toggle navigation"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
            </div>

            <div x-cloak x-show="mobileOpen" x-transition class="border-t border-line bg-white px-4 py-4 md:hidden">
                <nav class="flex flex-col gap-1" aria-label="Mobile customer navigation">
                    @foreach ($customerNav as $item)
                        @php
                            $isActive = request()->routeIs($item['active']);
                            $href = Route::has($item['route']) ? route($item['route']) : '#';
                        @endphp
                        <a
                            href="{{ $href }}"
                            @class([
                                'rounded-xl px-4 py-3 text-sm font-medium',
                                'bg-ivory text-ink' => $isActive,
                                'text-muted' => ! $isActive,
                            ])
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="mt-4 flex items-center justify-between border-t border-line pt-4">
                    @auth
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2">
                            <x-avatar :name="$user->name" size="sm" />
                            <span class="text-sm font-medium">{{ $user->name }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-btn variant="secondary" size="sm" type="submit">Logout</x-btn>
                        </form>
                    @else
                        <x-btn :href="route('login')" variant="secondary" size="sm">Sign in</x-btn>
                    @endauth
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
            @if (session('success') || session('error'))
                <div class="mb-6 rounded-xl border px-4 py-3 text-sm {{ session('error') ? 'border-red-200 bg-red-50 text-red-700' : 'border-line bg-ivory text-ink' }}">
                    {{ session('error') ?? session('success') }}
                </div>
            @endif

            @if ($title)
                <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 class="page-title">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="mt-4 max-w-2xl text-sm leading-6 text-muted">{{ $subtitle }}</p>
                        @endif
                    </div>

                    @isset($actions)
                        <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
                    @endisset
                </header>
            @endif

            {{ $slot }}
        </main>

        @stack('scripts')
    </body>
</html>
