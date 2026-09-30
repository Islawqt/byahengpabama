<x-layouts.auth :title="__('Forgot password')" :heading="__('Forgot your password?')" :intro="__('Ask a ByahengPabama admin to reset it for you. If email is set up, you can also get a reset link below.')">
    @if (session('status'))
        <x-ui.alert tone="ok" class="mb-4" role="status">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="grid gap-4">
        @csrf
        <x-ui.field :label="__('Email')" name="email" type="email" required autofocus autocomplete="username" inputmode="email" />
        <x-ui.button type="submit" block data-busy-label="{{ __('Sending…') }}">{{ __('Email me a reset link') }}</x-ui.button>
        <a class="text-center text-sm font-semibold" href="{{ route('login') }}">{{ __('Back to log in') }}</a>
    </form>
</x-layouts.auth>
