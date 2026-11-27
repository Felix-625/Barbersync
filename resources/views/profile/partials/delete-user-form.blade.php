<section class="space-y-6">
    <header>
        <p class="label">Danger zone</p>
        <h2 class="mt-2 font-display text-4xl">DELETE ACCOUNT</h2>
        <p class="mt-3 text-xs leading-5 text-muted">
            Once your account is deleted, all of its resources and data will be permanently deleted.
        </p>
    </header>

    <x-btn
        variant="secondary"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete account') }}</x-btn>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="font-display text-3xl">ARE YOU SURE?</h2>

            <p class="mt-3 text-xs leading-5 text-muted">
                Enter your password to permanently delete your account.
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-btn variant="ghost" x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-btn>

                <x-btn variant="primary" type="submit">
                    {{ __('Delete account') }}
                </x-btn>
            </div>
        </form>
    </x-modal>
</section>
