<x-layouts.auth :title="__('Choose your password')" :heading="__('Choose your own password')" :intro="__('Your account was created with a temporary password. Choose one only you know before continuing.')">
    <form method="POST" action="{{ route('password.change.update') }}" class="grid gap-4">
        @csrf
        @method('PUT')
        <x-ui.field :label="__('Temporary password')" name="current_password" revealable required autofocus autocomplete="current-password" />
        <x-ui.field :label="__('New password')" name="password" revealable required autocomplete="new-password" :hint="__('At least 10 characters.')" />
        <x-ui.field :label="__('Confirm new password')" name="password_confirmation" type="password" required autocomplete="new-password" />
        <x-ui.button type="submit" size="lg" block data-busy-label="{{ __('Saving…') }}">{{ __('Save and continue') }}</x-ui.button>
    </form>
    <x-slot:footer>
        {{ __('Signed in as :email', ['email' => auth()->user()->email]) }} ·
        <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit" class="font-semibold underline" style="color: var(--brand-text)">{{ __('Log out') }}</button></form>
    </x-slot:footer>
</x-layouts.auth>
