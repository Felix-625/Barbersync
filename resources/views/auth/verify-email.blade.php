<x-layouts.auth
    title="VERIFY YOUR EMAIL"
    subtitle="Before getting started, please verify your email address using the link we sent you."
>
    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 rounded-xl border border-line bg-ivory px-4 py-3 text-xs leading-5 text-ink">
            A new verification link has been sent to the email address you provided.
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-btn variant="primary" type="submit" class="w-full">RESEND VERIFICATION EMAIL</x-btn>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-btn variant="secondary" type="submit" class="w-full">LOG OUT</x-btn>
        </form>
    </div>
</x-layouts.auth>
