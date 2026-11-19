<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The public bulletin board.
 */
class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $category = in_array($request->query('category'), Announcement::categories(), true) ? $request->query('category') : null;

        return view('announcements.index', [
            'category' => $category,
            'categories' => Announcement::categories(),
            'posts' => Announcement::live()
                ->when($category, fn ($q) => $q->where('category', $category))
                ->orderByDesc('is_pinned')
                ->latest('published_at')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function show(Announcement $announcement): View
    {
        // Drafts, scheduled and expired posts aren't public.
        abort_unless($announcement->status() === 'live', 404);

        // Count the visit for the analytics page (not a page fetched ahead of a tap).
        if (! str_contains((string) request()->header('Sec-Purpose'), 'prefetch')) {
            Announcement::whereKey($announcement->id)->toBase()->increment('view_count');
        }

        return view('announcements.show', [
            'post' => $announcement,
            'more' => Announcement::live()->whereKeyNot($announcement->id)->latest('published_at')->limit(3)->get(),
        ]);
    }
}
