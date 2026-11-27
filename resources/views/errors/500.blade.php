<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>500 Server Error — BarberSync</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-paper flex flex-col justify-between p-6">
        <header class="flex justify-between items-center max-w-5xl mx-auto w-full">
            <x-logo />
            <a href="{{ url('/') }}" class="text-xs uppercase tracking-widest text-muted hover:text-ink font-semibold">Home</a>
        </header>

        <main class="max-w-md mx-auto w-full text-center my-12">
            <div class="card p-8 lg:p-10">
                <span class="inline-block rounded-full bg-red-100 border border-red-200 px-3 py-1 text-[11px] font-bold tracking-widest uppercase text-red-800">
                    500 Server Error
                </span>
                <h1 class="font-display text-5xl lg:text-6xl uppercase tracking-tight text-ink mt-4 leading-none">
                    SERVER ERROR
                </h1>
                <p class="mt-4 text-xs text-muted leading-relaxed">
                    Something went wrong processing your request. The issue has been logged for review.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <x-btn :href="auth()->check() ? route(auth()->user()->homeRoute()) : route('home')" size="sm" class="w-full sm:w-auto">
                        Return Home
                    </x-btn>
                </div>
            </div>
        </main>

        <footer class="text-center text-[10px] uppercase tracking-widest text-muted">
            &copy; {{ date('Y') }} BarberSync. All rights reserved.
        </footer>
    </body>
</html>
