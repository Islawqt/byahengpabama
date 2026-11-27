<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Published bulletins only (no drafts, scheduled or expired posts), pinned
 * first, in the app's language when a Tagalog or Bisaya version was written.
 */
class NewsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $category = in_array($request->query('category'), Announcement::categories(), true) ? $request->query('category') : null;
        $posts = Announcement::live()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->paginate(10);

        return response()->json([
            'categories' => collect(Announcement::categories())->map(fn (string $c) => [
                'name' => $c,
                'label' => AnnouncementCategory::label($c),
                'tone' => AnnouncementCategory::toneFor($c),
            ])->values(),
            'posts' => collect($posts->items())->map(fn (Announcement $a) => $this->summary($a))->values(),
            'page' => $posts->currentPage(),
            'hasMore' => $posts->hasMorePages(),
        ]);
    }

    public function show(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($announcement->status() === 'live', 404);

        if (! $request->boolean('prefetch')) {
            Announcement::whereKey($announcement->id)->toBase()->increment('view_count');
        }

        return response()->json($this->summary($announcement) + [
            'body' => $announcement->localizedBody(),
            'url' => route('announcements.show', $announcement),
        ]);
    }

    private function summary(Announcement $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->localizedTitle(),
            'excerpt' => $a->excerpt(),
            'category' => $a->category,
            'categoryLabel' => AnnouncementCategory::label($a->category),
            'tone' => AnnouncementCategory::toneFor($a->category),
            'pinned' => $a->is_pinned,
            'busNumber' => $a->bus_number,
            'publishedAt' => $a->published_at->toIso8601String(),
        ];
    }
}
