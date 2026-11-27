<x-layouts.auth
    title="FORGOT PASSWORD"
    subtitle="Enter your email address and we will send you a link to choose a new password."
>
    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email address" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                :value="old('email')"
                placeholder="juan.santos@email.com"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-btn variant="primary" type="submit" class="w-full">SEND RESET LINK</x-btn>
    </form>

    <p class="mt-7 text-center text-xs text-muted">
        Remembered it?
        <a href="{{ route('login') }}" class="font-semibold text-ink underline-offset-4 hover:underline">Back to sign in</a>
    </p>
</x-layouts.auth>
