<x-layouts.auth :title="__('Reset password')" :heading="__('Choose a new password')">
    <form method="POST" action="{{ route('password.store') }}" class="grid gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.field :label="__('Email')" name="email" type="email" :value="$request->email" required autocomplete="username" />
        <x-ui.field :label="__('New password')" name="password" revealable required autocomplete="new-password" :hint="__('At least 10 characters.')" />
        <x-ui.field :label="__('Confirm new password')" name="password_confirmation" type="password" required autocomplete="new-password" />
        <x-ui.button type="submit" block data-busy-label="{{ __('Saving…') }}">{{ __('Save new password') }}</x-ui.button>
    </form>
</x-layouts.auth>
