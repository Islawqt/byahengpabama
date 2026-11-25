@php($tones = ['draft' => 'neutral', 'scheduled' => 'info', 'live' => 'ok', 'expired' => 'neutral'])
<x-layouts.admin title="Bulletins" active="bulletins" heading="Bulletins" intro="Announcements on the landing page and the Announcements page. Pinned posts show first.">
    <x-slot:actions>
        <x-ui.button variant="secondary" :href="route('admin.categories.index')">Categories</x-ui.button>
        <x-ui.button :href="route('admin.announcements.create')" icon="info">New post</x-ui.button>
    </x-slot:actions>

    <x-ui.card flush>
        @if ($posts->isEmpty())
            <x-ui.empty title="No posts yet" icon="info">
                Post advisories, schedule changes and other news for passengers.
                <x-slot:actions><x-ui.button size="sm" :href="route('admin.announcements.create')">Write the first post</x-ui.button></x-slot:actions>
            </x-ui.empty>
        @else
            <table class="data-table" data-stack="md">
                <thead><tr><th>Post</th><th>Category</th><th>Status</th><th>Shown</th><th></th></tr></thead>
                <tbody>
                    @foreach ($posts as $post)
                        @php($status = $post->status())
                        <tr>
                            <td data-label="Post">
                                <a class="font-semibold" href="{{ route('admin.announcements.edit', $post) }}">{{ $post->title }}</a>
                                @if ($post->is_pinned)<x-ui.badge tone="danger" class="ml-1">Pinned</x-ui.badge>@endif
                                <br><span class="muted text-sm">{{ collect(['English', $post->title_fil ? 'Tagalog' : null, $post->title_ceb ? 'Bisaya' : null])->filter()->join(' + ') }}</span>
                            </td>
                            <td data-label="Category"><x-ui.badge :tone="\App\Models\AnnouncementCategory::toneFor($post->category)">{{ $post->category }}</x-ui.badge></td>
                            <td data-label="Status"><x-ui.badge :tone="$tones[$status]">{{ ucfirst($status) }}</x-ui.badge></td>
                            <td data-label="Shown" class="text-sm">
                                @if ($post->published_at)
                                    {{ $status === 'scheduled' ? 'From' : 'Since' }} {{ $post->published_at->format('M j, g:i A') }}
                                @else
                                    <span class="muted">Not published</span>
                                @endif
                                @if ($post->expires_at)<br><span class="muted">{{ $status === 'expired' ? 'Ended' : 'Until' }} {{ $post->expires_at->format('M j, g:i A') }}</span>@endif
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-2">
                                    <x-ui.button size="sm" variant="secondary" :href="route('admin.announcements.edit', $post)">Edit</x-ui.button>
                                    <form method="POST" action="{{ route('admin.announcements.pin', $post) }}">@csrf @method('PATCH')
                                        <x-ui.button type="submit" size="sm" variant="quiet">{{ $post->is_pinned ? 'Unpin' : 'Pin' }}</x-ui.button>
                                    </form>
                                    @if ($post->published_at)
                                        <form method="POST" action="{{ route('admin.announcements.unpublish', $post) }}">@csrf @method('PATCH')
                                            <x-ui.button type="submit" size="sm" variant="quiet">Unpublish</x-ui.button>
                                        </form>
                                    @endif
                                    @if ($status === 'live')
                                        <x-ui.button size="sm" variant="quiet" :href="route('announcements.show', $post)" target="_blank">View</x-ui.button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ui.card>
</x-layouts.admin>
