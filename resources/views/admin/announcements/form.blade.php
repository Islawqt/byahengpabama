@php
    $editing = $post->exists;
    $publish = old('publish', match (true) {
        ! $editing => 'now',
        $post->published_at === null => 'draft',
        $post->published_at->isFuture() => 'schedule',
        default => 'now',
    });
@endphp
<x-layouts.admin :title="$editing ? 'Edit post' : 'New post'" active="bulletins" :heading="$editing ? 'Edit post' : 'New post'" intro="Plain text only, no images, so it loads fast on weak signal. The Tagalog version is optional: if it's blank, the post shows as written.">
    <form method="POST" action="{{ $editing ? route('admin.announcements.update', $post) : route('admin.announcements.store') }}" class="bento">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-ui.card class="span-8" title="The post">
            <div class="grid gap-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select label="Category" name="category" :options="collect(\App\Models\Announcement::categories())->mapWithKeys(fn ($c) => [$c => $c])->all()" :selected="$post->category" hint="Add your own under Bulletins › Categories." />
                    <x-ui.field label="Bus number (optional)" name="bus_number" :value="$post->bus_number" maxlength="20" hint="For Lost and Found: the bus the item was found on." />
                </div>
                <x-ui.field label="Title (English)" name="title" :value="$post->title" required maxlength="120" />
                <x-ui.field label="Message (English)" name="body" type="textarea" :value="$post->body" required maxlength="2000" rows="7" hint="Up to 2,000 characters. Leave a blank line between paragraphs." />
                <hr class="divider">
                <x-ui.field label="Title (Tagalog, optional)" name="title_fil" :value="$post->title_fil" maxlength="150" lang="fil" />
                <x-ui.field label="Message (Tagalog, optional)" name="body_fil" type="textarea" :value="$post->body_fil" maxlength="2500" rows="7" lang="fil" hint="Shown when a passenger picks Tagalog." />
                <hr class="divider">
                <x-ui.field label="Title (Cebuano, optional)" name="title_ceb" :value="$post->title_ceb" maxlength="150" lang="ceb" />
                <x-ui.field label="Message (Cebuano, optional)" name="body_ceb" type="textarea" :value="$post->body_ceb" maxlength="2500" rows="7" lang="ceb" hint="Shown when a passenger picks Bisaya. Left empty, the English shows." />
            </div>
        </x-ui.card>

        <div class="span-4 grid content-start gap-4">
            <x-ui.card title="When to show it">
                <fieldset class="fieldset grid gap-2">
                    <legend class="field-label">Publish</legend>
                    @foreach (['now' => 'Publish now', 'schedule' => 'Schedule for later', 'draft' => 'Save as draft (hidden)'] as $value => $label)
                        <label class="check"><input type="radio" name="publish" value="{{ $value }}" @checked($publish === $value)><span>{{ $label }}</span></label>
                    @endforeach
                </fieldset>
                <div class="mt-3 grid gap-4">
                    <x-ui.field label="Publish on (if scheduled)" name="publish_at" type="datetime-local" :value="$post->published_at?->isFuture() ? $post->published_at->format('Y-m-d\TH:i') : null" />
                    <x-ui.field label="Hide after (optional)" name="expires_at" type="datetime-local" :value="$post->expires_at?->format('Y-m-d\TH:i')" hint="For advisories that end, like road work." />
                    <label class="check"><input type="hidden" name="is_pinned" value="0"><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $post->is_pinned))><span>Pin to the top</span></label>
                </div>
            </x-ui.card>

            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit" data-busy-label="Saving…">{{ $editing ? 'Save changes' : 'Save post' }}</x-ui.button>
                <x-ui.button variant="quiet" :href="route('admin.announcements.index')">Cancel</x-ui.button>
            </div>
        </div>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('admin.announcements.destroy', $post) }}" class="mt-6" onsubmit="return confirm('Delete this post for good?')">
            @csrf @method('DELETE')
            <x-ui.button type="submit" variant="danger" size="sm">Delete post</x-ui.button>
        </form>
    @endif
</x-layouts.admin>
