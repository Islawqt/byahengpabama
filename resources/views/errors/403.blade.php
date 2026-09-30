<x-error-page code="403" title="This page isn't for your account">
    @auth
        You're signed in as {{ auth()->user()->name }} ({{ auth()->user()->role->label() }}).
        Only admins can open this page.
    @else
        Please log in with an account that can open this page.
    @endauth
    <x-slot:actions>
        @auth
            <x-ui.button :href="route('dashboard')">Go to my page</x-ui.button>
        @else
            <x-ui.button :href="route('login')">Log in</x-ui.button>
        @endauth
        <x-ui.button variant="secondary" :href="route('welcome')">Home page</x-ui.button>
    </x-slot:actions>
</x-error-page>
