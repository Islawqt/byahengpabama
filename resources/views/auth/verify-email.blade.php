<x-layouts.auth :title="__('Verify email')" :heading="__('Verify your email')" :intro="__('We sent a link to your email address. Open it to finish setting up your account.')">
    @if (session('status') === 'verification-link-sent')
        <x-ui.alert tone="ok" class="mb-4" role="status">{{ __('A new link has been sent.') }}</x-ui.alert>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit">{{ __('Send the link again') }}</x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="quiet">{{ __('Log out') }}</x-ui.button>
        </form>
    </div>
</x-layouts.auth>
