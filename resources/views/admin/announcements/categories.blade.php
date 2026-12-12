<x-layouts.admin title="Bulletin categories" active="bulletins" heading="Categories" intro="Group posts so passengers can filter them. New posts start with the default category.">
    <x-slot:actions><x-ui.button variant="secondary" :href="route('admin.announcements.index')">Back to bulletins</x-ui.button></x-slot:actions>

    @error('category')<x-ui.alert tone="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror

    <div class="bento">
        <x-ui.card flush class="span-8" title="Categories">
            <table class="data-table" data-stack="md">
                <thead><tr><th>Category</th><th>Tagalog</th><th class="num">Posts</th><th></th></tr></thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td data-label="Category">
                                <x-ui.badge :tone="$category->tone">{{ $category->name }}</x-ui.badge>
                                @if ($category->is_default)<span class="muted text-sm ml-1">Default</span>@endif
                            </td>
                            <td data-label="Tagalog" class="text-sm">{{ $category->name_fil ?: '—' }}</td>
                            <td data-label="Posts" class="num">{{ $counts[$category->name] ?? 0 }}</td>
                            <td class="text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @unless ($category->is_default)
                                        <form method="POST" action="{{ route('admin.categories.default', $category) }}">@csrf @method('PATCH')
                                            <x-ui.button type="submit" size="sm" variant="secondary">Make default</x-ui.button>
                                        </form>
                                        @if (($counts[$category->name] ?? 0) === 0)
                                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}">@csrf @method('DELETE')
                                                <x-ui.button type="submit" size="sm" variant="quiet">Remove</x-ui.button>
                                            </form>
                                        @endif
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <x-ui.card class="span-4" title="Add a category">
            <form method="POST" action="{{ route('admin.categories.store') }}" class="grid gap-4">
                @csrf
                <x-ui.field label="Name (English)" name="name" required maxlength="30" hint="For example: Lost and Found, Weather, Promo." />
                <x-ui.field label="Name (Tagalog, optional)" name="name_fil" maxlength="40" lang="fil" />
                <x-ui.select label="Colour" name="tone" :options="\App\Models\AnnouncementCategory::TONES" selected="neutral" />
                <x-ui.select label="Icon" name="icon" :options="\App\Models\AnnouncementCategory::ICONS" selected="info" />
                <div><x-ui.button type="submit">Add category</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.admin>
