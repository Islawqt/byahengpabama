@props(['post', 'featured' => false])
<a href="{{ route('announcements.show', $post) }}" {{ $attributes->merge(['class' => 'card card-link post-card'.($featured ? ' post-card-featured' : '')]) }}>
    <div class="post-meta">
        @if ($post->is_pinned)<x-ui.badge tone="danger">{{ __('Pinned') }}</x-ui.badge>@endif
        <x-ui.badge :tone="\App\Models\Announcement::TONES[$post->category] ?? 'neutral'">{{ __($post->category) }}</x-ui.badge>
        <time datetime="{{ $post->published_at->toIso8601String() }}" class="post-date">{{ $post->published_at->isoFormat('LL') }}</time>
    </div>
    <h3 class="card-link-title post-title">{{ $post->localizedTitle() }}</h3>
    <p class="post-excerpt">{{ $post->excerpt($featured ? 220 : 140) }}</p>
</a>
