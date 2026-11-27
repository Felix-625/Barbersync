<x-layouts.auth
    title="CREATE AN ACCOUNT"
    subtitle="Join BarberSync and book your next cut in seconds."
>
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="name" value="Full name" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                :value="old('name')"
                placeholder="Juan Santos"
                required
                autofocus
                autocomplete="name"
            />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email address" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                :value="old('email')"
                placeholder="juan.santos@email.com"
                required
                autocomplete="email"
            />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="phone" value="Mobile number (optional)" />
            <x-text-input
                id="phone"
                name="phone"
                type="tel"
                :value="old('phone')"
                placeholder="0917 123 4567"
                autocomplete="tel"
                inputmode="tel"
            />
            <p class="mt-2 text-[10px] leading-4 text-muted">Use a Philippine mobile number so you can sign in with either your email or your phone.</p>
            <x-input-error :messages="$errors->get('phone')" />
        </div>

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-text-input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-btn variant="primary" type="submit" class="w-full">CREATE ACCOUNT</x-btn>
    </form>

    <p class="mt-7 text-center text-xs text-muted">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-ink underline-offset-4 hover:underline">Sign in</a>
    </p>
</x-layouts.auth>
