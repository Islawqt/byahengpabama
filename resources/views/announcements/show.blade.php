<x-layouts.public :title="$post->localizedTitle()" :description="$post->excerpt(200)" active="announcements">
    <x-slot:head>
        {{-- Link previews on Facebook and Messenger --}}
        <meta property="og:type" content="article">
        <meta property="og:site_name" content="ByahengPabama">
        <meta property="og:title" content="{{ $post->localizedTitle() }}">
        <meta property="og:description" content="{{ $post->excerpt(200) }}">
        <meta property="og:url" content="{{ route('announcements.show', $post) }}">
        <meta property="og:image" content="{{ asset('images/icon-512.png') }}">
        <meta property="og:locale" content="{{ app()->getLocale() === 'fil' ? 'fil_PH' : 'en_PH' }}">
        <meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
        <meta name="twitter:card" content="summary">
    </x-slot:head>

    <a class="font-semibold" href="{{ route('announcements.index') }}">← {{ __('All announcements') }}</a>

    <article class="mt-5">
        <div class="post-meta">
            @if ($post->is_pinned)<x-ui.badge tone="danger">{{ __('Pinned') }}</x-ui.badge>@endif
            <x-ui.badge :tone="\App\Models\AnnouncementCategory::toneFor($post->category)">{{ \App\Models\AnnouncementCategory::label($post->category) }}</x-ui.badge>
            <time datetime="{{ $post->published_at->toIso8601String() }}" class="post-date">{{ __('Posted :date', ['date' => $post->published_at->isoFormat('LLL')]) }}</time>
        </div>
        <h1 class="mt-3 text-3xl">{{ $post->localizedTitle() }}</h1>
        @if ($post->bus_number)
            <p class="post-bus mt-2"><x-ui.icon name="bus" /><span>{{ __('Bus :number', ['number' => $post->bus_number]) }}</span></p>
        @endif
        <div class="post-body mt-4">
            @foreach (preg_split('/\n\s*\n/', trim($post->localizedBody())) as $paragraph)
                <p>{!! nl2br(e($paragraph)) !!}</p>
            @endforeach
        </div>
        @if ($post->category === 'Lost and Found')
            <x-lost-and-found class="mt-5" />
        @endif
        @if ($post->expires_at)
            <p class="field-hint mt-5">{{ __('This notice is shown until :date.', ['date' => $post->expires_at->isoFormat('LLL')]) }}</p>
        @endif
        <div class="mt-5">
            <button type="button" class="btn btn-secondary btn-sm copy-link" data-copy-link="{{ route('announcements.show', $post) }}" data-copied-label="{{ __('Link copied') }}"><x-ui.icon name="copy" class="copy-icon" /><x-ui.icon name="check" class="copied-icon" /><span>{{ __('Copy link') }}</span></button>
        </div>
    </article>

    @if ($more->isNotEmpty())
        <section class="section" aria-labelledby="more-h">
            <h2 id="more-h">{{ __('More announcements') }}</h2>
            <div class="mt-4 grid gap-3">
                @foreach ($more as $other)
                    <x-announcement-card :post="$other" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.public>
