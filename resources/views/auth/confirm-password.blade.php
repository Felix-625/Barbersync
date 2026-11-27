<x-layouts.auth
    title="CONFIRM PASSWORD"
    subtitle="This is a secure area. Please confirm your password before continuing."
>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input
                id="password"
                name="password"
                type="password"
                required
                autofocus
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <x-btn variant="primary" type="submit" class="w-full">CONFIRM</x-btn>
    </form>
</x-layouts.auth>
