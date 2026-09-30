<x-error-page code="419" :title="__('This page expired')">
    {{ __('For your security, forms expire after a while. Go back, reload the page, and try again.') }}
    <x-slot:actions>
        <x-ui.button :href="url()->previous()" icon="refresh">{{ __('Go back and reload') }}</x-ui.button>
        <x-ui.button variant="secondary" :href="route('login')">{{ __('Log in again') }}</x-ui.button>
    </x-slot:actions>
</x-error-page>
