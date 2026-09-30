<x-layouts.auth :title="__('Confirm password')" :heading="__('Confirm your password')" :intro="__('This is a protected area. Enter your password to continue.')">
    <form method="POST" action="{{ route('password.confirm') }}" class="grid gap-4">
        @csrf
        <x-ui.field :label="__('Password')" name="password" revealable required autofocus autocomplete="current-password" />
        <x-ui.button type="submit" block data-busy-label="{{ __('Checking…') }}">{{ __('Continue') }}</x-ui.button>
    </form>
</x-layouts.auth>
