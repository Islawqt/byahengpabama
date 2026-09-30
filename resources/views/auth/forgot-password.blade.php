<x-layouts.auth title="Forgot password" heading="Forgot your password?" intro="Ask a ByahengPabama admin to reset it for you from Accounts. If email is set up, you can also get a reset link below.">
    @if (session('status'))
        <x-ui.alert tone="ok" class="mb-4" role="status">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="grid gap-4">
        @csrf
        <x-ui.field label="Email" name="email" type="email" required autofocus autocomplete="username" inputmode="email" />
        <x-ui.button type="submit" block data-busy-label="Sending…">Email me a reset link</x-ui.button>
        <a class="text-center text-sm font-semibold" href="{{ route('login') }}">Back to log in</a>
    </form>
</x-layouts.auth>
