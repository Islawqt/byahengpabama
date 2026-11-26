@props(['post', 'featured' => false])
<a href="{{ route('announcements.show', $post) }}" {{ $attributes->merge(['class' => 'card card-link post-card'.($featured ? ' post-card-featured' : '')]) }}>
    <div class="post-meta">
        @if ($post->is_pinned && ! $featured)<x-ui.badge tone="danger">{{ __('Pinned') }}</x-ui.badge>@endif
        <x-ui.badge :tone="\App\Models\AnnouncementCategory::toneFor($post->category)">{{ \App\Models\AnnouncementCategory::label($post->category) }}</x-ui.badge>
        @if ($post->bus_number)<x-ui.badge tone="neutral">{{ __('Bus :number', ['number' => $post->bus_number]) }}</x-ui.badge>@endif
        <time datetime="{{ $post->published_at->toIso8601String() }}" class="post-date">{{ $post->published_at->isoFormat('LL') }}</time>
    </div>
    <h3 class="card-link-title post-title">{{ $post->localizedTitle() }}</h3>
    <p class="post-excerpt">{{ $post->excerpt($featured ? 220 : 140) }}</p>
</a>
