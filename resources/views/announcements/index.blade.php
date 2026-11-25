<x-layouts.public :title="__('Announcements')" width="page" active="announcements"
    :document-title="$category ? \App\Models\AnnouncementCategory::label($category).' · '.__('Pabama bus announcements').' · ByahengPabama' : __('Pabama bus announcements, advisories and lost and found').' · ByahengPabama'"
    :description="__('Advisories, schedule changes, lost and found items and news from Pabama Corporation, for passengers between CDO Agora Terminal and Kibawe.')">
    <div class="section-header">
        <div>
            <h1 class="text-3xl">{{ __('Announcements') }}</h1>
            <p class="lede mt-1">{{ __('Advisories, schedule changes and news from Pabama.') }}</p>
        </div>
    </div>

    <nav class="chips mb-5" data-tour="categories" aria-label="{{ __('Filter by category') }}">
        <a class="chip" href="{{ route('announcements.index') }}" @unless ($category) aria-current="true" @endunless>{{ __('All') }}</a>
        @foreach ($categories as $option)
            <a class="chip" href="{{ route('announcements.index', ['category' => $option]) }}" @if ($category === $option) aria-current="true" @endif>{{ \App\Models\AnnouncementCategory::label($option) }}</a>
        @endforeach
    </nav>

    @if ($posts->isEmpty())
        <x-ui.card>
            <x-ui.empty :title="$category ? __('No :category posts right now', ['category' => \App\Models\AnnouncementCategory::label($category)]) : __('No announcements right now')" icon="info">
                {{ __('Check back later for advisories and schedule changes.') }}
            </x-ui.empty>
        </x-ui.card>
    @else
        <div class="post-grid">
            @foreach ($posts as $post)
                <x-announcement-card :post="$post" :featured="$post->is_pinned" :class="$post->is_pinned ? 'post-span-full' : ''" />
            @endforeach
        </div>

        @if ($posts->hasPages())
            <nav class="pager" aria-label="{{ __('Pages') }}">
                @if ($posts->previousPageUrl())<x-ui.button variant="secondary" :href="$posts->previousPageUrl()">{{ __('Newer') }}</x-ui.button>@else<span></span>@endif
                @if ($posts->nextPageUrl())<x-ui.button variant="secondary" :href="$posts->nextPageUrl()">{{ __('Older') }}</x-ui.button>@endif
            </nav>
        @endif
    @endif
    <x-tour :steps="[
        ['[data-tour=categories]', __('Categories'), __('Show only one kind of post, like Lost and Found.')],
        ['.post-card', __('Announcements'), __('Tap a post to read all of it and copy its link to share.')],
    ]" />
</x-layouts.public>
