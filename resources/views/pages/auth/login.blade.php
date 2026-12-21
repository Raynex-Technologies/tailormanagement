<x-layouts::auth>
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Sign in to TailorPro')" />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="username" required autofocus />
            <flux:input name="password" type="password" :label="__('Password')" autocomplete="current-password" required viewable />

            @if (Route::has('password.request'))
                <flux:link :href="route('password.request')" wire:navigate class="self-end text-sm">{{ __('Forgot password?') }}</flux:link>
            @endif

            <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">{{ __('Login') }}</flux:button>
        </form>

        @if (Route::has('register'))
            <p class="text-center text-sm text-zinc-600 dark:text-zinc-300">
                {{ __("Don't have an account?") }}
                <flux:link :href="route('register')" wire:navigate>{{ __('Sign up') }}</flux:link>
            </p>
        @endif
    </div>
    <script>
        window.addEventListener('pageshow', (event) => {
            const navigation = window.performance.getEntriesByType?.('navigation')?.[0];

            if (event.persisted || navigation?.type === 'back_forward') {
                window.location.reload();
            }
        });
    </script>
</x-layouts::auth>
