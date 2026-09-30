<x-error-page code="403" :title="__('This page isn\'t for your account')">
    @auth
        {{ __('You\'re signed in as :name (:role). Only admins can open this page.', ['name' => auth()->user()->name, 'role' => __(auth()->user()->role->label())]) }}
    @else
        {{ __('Please log in with an account that can open this page.') }}
    @endauth
    <x-slot:actions>
        @auth
            <x-ui.button :href="route('dashboard')">{{ __('Go to my page') }}</x-ui.button>
        @else
            <x-ui.button :href="route('login')">{{ __('Log in') }}</x-ui.button>
        @endauth
        <x-ui.button variant="secondary" :href="route('welcome')">{{ __('Home page') }}</x-ui.button>
    </x-slot:actions>
</x-error-page>
