@props([
    'title' => null,
    'subtitle' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' — ' : '' }}BarberSync</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-paper">
        <div class="min-h-screen lg:grid lg:grid-cols-2">
            <aside class="relative hidden overflow-hidden bg-ink px-10 py-12 text-white lg:flex lg:flex-col xl:px-16 xl:py-14">
                <x-logo variant="light" />

                <div class="my-auto max-w-[600px] py-14">
                    <h1 class="font-display text-[clamp(4.2rem,7.2vw,7rem)] leading-[0.82] tracking-[-0.015em] text-white">
                        FRESH CUTS.
                    </h1>
                    <h1 class="mt-10 font-display text-[clamp(4.2rem,7.2vw,7rem)] leading-[0.82] tracking-[-0.015em] text-ivory">
                        ZERO WAIT.
                    </h1>

                    <p class="mt-10 max-w-[340px] text-sm leading-7 text-white/60">
                        Book your barber online, see real-time availability, and skip the queue. One shop. One schedule. Zero double bookings.
                    </p>

                    <x-bar-strip class="mt-10" />
                </div>
            </aside>

            <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-8 lg:px-12">
                <div class="w-full max-w-[500px]">
                    <div class="mb-8 flex justify-center lg:hidden">
                        <x-logo />
                    </div>

                    <div class="rounded-2xl bg-white px-6 py-8 shadow-[0_1px_0_rgba(0,0,0,0.04)] sm:px-10 sm:py-10 lg:px-12 lg:py-11">
                        @if ($title)
                            <h1 class="font-display text-[42px] leading-[0.9] tracking-[-0.01em] sm:text-[48px]">
                                {{ $title }}
                            </h1>
                        @endif

                        @if ($subtitle)
                            <p class="mt-4 text-sm leading-6 text-muted">
                                {{ $subtitle }}
                            </p>
                        @endif

                        <div class="mt-8">
                            {{ $slot }}
                        </div>
                    </div>

                    @isset($footer)
                        <div class="mt-6 text-center text-xs text-muted">
                            {{ $footer }}
                        </div>
                    @endisset
                </div>
            </main>
        </div>
    </body>
</html>
