@props(['code', 'title'])
<x-layouts.public :title="$title">
    <div class="py-6 error-hero">
        <p class="error-code">{{ $code }}</p>
        <x-bus-scene :scene="(string) $code" />
        <p class="eyebrow mt-4">{{ __('Error :code', ['code' => $code]) }}</p>
        <h1 class="mt-2 text-3xl">{{ $title }}</h1>
        <div class="lede mt-3 mx-auto max-w-xl">{{ $slot }}</div>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            @isset($actions)
                {{ $actions }}
            @else
                <x-ui.button :href="route('welcome')">{{ __('Go to the home page') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('passenger')" icon="bus">{{ __('Track a bus') }}</x-ui.button>
            @endisset
        </div>
    </div>
</x-layouts.public>
