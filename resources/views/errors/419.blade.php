<x-error-page code="419" title="This page expired">
    For your security, forms expire after a while, and when the demo data is reset.
    Go back, reload the page, and try again.
    <x-slot:actions>
        <x-ui.button :href="url()->previous()" icon="refresh">Go back and reload</x-ui.button>
        <x-ui.button variant="secondary" :href="route('login')">Log in again</x-ui.button>
    </x-slot:actions>
</x-error-page>
