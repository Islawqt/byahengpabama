<x-layouts.auth title="Reset password" heading="Choose a new password">
    <form method="POST" action="{{ route('password.store') }}" class="grid gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.field label="Email" name="email" type="email" :value="$request->email" required autocomplete="username" />
        <x-ui.field label="New password" name="password" revealable required autocomplete="new-password" hint="At least 8 characters." />
        <x-ui.field label="Confirm new password" name="password_confirmation" type="password" required autocomplete="new-password" />
        <x-ui.button type="submit" block data-busy-label="Saving…">Save new password</x-ui.button>
    </form>
</x-layouts.auth>
