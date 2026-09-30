<x-layouts.auth title="Choose your password" heading="Choose your own password" intro="Your account was created with a temporary password. Choose one only you know before continuing.">
    <form method="POST" action="{{ route('password.change.update') }}" class="grid gap-4">
        @csrf
        @method('PUT')
        <x-ui.field label="Temporary password" name="current_password" revealable required autofocus autocomplete="current-password" />
        <x-ui.field label="New password" name="password" revealable required autocomplete="new-password" hint="At least 8 characters." />
        <x-ui.field label="Confirm new password" name="password_confirmation" type="password" required autocomplete="new-password" />
        <x-ui.button type="submit" size="lg" block data-busy-label="Saving…">Save and continue</x-ui.button>
    </form>
    <x-slot:footer>
        Signed in as {{ auth()->user()->email }} ·
        <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit" class="font-semibold underline" style="color: var(--brand-text)">Log out</button></form>
    </x-slot:footer>
</x-layouts.auth>
