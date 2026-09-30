<x-layouts.auth title="Confirm password" heading="Confirm your password" intro="This is a protected area. Enter your password to continue.">
    <form method="POST" action="{{ route('password.confirm') }}" class="grid gap-4">
        @csrf
        <x-ui.field label="Password" name="password" revealable required autofocus autocomplete="current-password" />
        <x-ui.button type="submit" block data-busy-label="Checking…">Continue</x-ui.button>
    </form>
</x-layouts.auth>
