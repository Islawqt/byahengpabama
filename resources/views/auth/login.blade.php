<x-layouts.auth title="Log in" heading="Log in" intro="For Pabama admins and Line Inspectors.">
    @if (session('status'))
        <x-ui.alert tone="ok" class="mb-4" role="status">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="grid gap-4" novalidate>
        @csrf
        <x-ui.field label="Email" name="email" type="email" required autofocus autocomplete="username" inputmode="email" />
        <x-ui.field label="Password" name="password" revealable required autocomplete="current-password" />

        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="check">
                <input type="checkbox" name="remember" @checked(old('remember'))>
                <span>Keep me logged in</span>
            </label>
            @if (Route::has('password.request'))
                <a class="text-sm font-semibold" href="{{ route('password.request') }}">Forgot password?</a>
            @endif
        </div>

        <x-ui.button type="submit" size="lg" block data-busy-label="Logging in…">Log in</x-ui.button>
    </form>
</x-layouts.auth>
