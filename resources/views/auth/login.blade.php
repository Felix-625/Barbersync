<x-layouts.auth
    title="WELCOME BACK"
    subtitle="Please sign in to manage or book your appointments."
>
    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="login" value="Email / Mobile" />
            <x-text-input
                id="login"
                name="login"
                type="text"
                :value="old('login')"
                placeholder="juan.santos@email.com or 0917 123 4567"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('login')" />
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between gap-4">
                <x-input-label for="password" value="Password" class="mb-0" />
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-[11px] font-semibold text-ink underline-offset-4 hover:underline">
                        Forgot password?
                    </a>
                @endif
            </div>

            <x-text-input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="flex w-fit cursor-pointer items-center gap-2.5 text-xs text-ink">
            <input
                id="remember_me"
                name="remember"
                type="checkbox"
                class="h-4 w-4 rounded-[3px] border border-line bg-paper accent-ink focus:ring-ink"
                @checked(old('remember', true))
            >
            <span>Remember me</span>
        </label>

        <x-btn variant="primary" type="submit" class="w-full">LOG IN</x-btn>
    </form>

    <div class="my-7 flex items-center gap-4">
        <span class="divider"></span>
        <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Or</span>
        <span class="divider"></span>
    </div>

    <x-btn
        :href="route('services.index')"
        variant="secondary"
        class="w-full"
    >
        Continue as customer
    </x-btn>

    <p class="mt-7 text-center text-xs text-muted">
        No account yet?
        <a href="{{ route('register') }}" class="font-semibold text-ink underline-offset-4 hover:underline">Create an account</a>
    </p>
</x-layouts.auth>
