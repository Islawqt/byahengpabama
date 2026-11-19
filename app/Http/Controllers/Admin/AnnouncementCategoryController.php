<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin › Bulletins › Categories: add categories, pick the default for new
 * posts, and remove ones no post uses.
 */
class AnnouncementCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.categories', [
            'categories' => AnnouncementCategory::query()->orderByDesc('is_default')->orderBy('name')->get(),
            'counts' => Announcement::query()->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('announcement_categories', 'name')],
            'name_fil' => ['nullable', 'string', 'max:40'],
            'tone' => ['required', Rule::in(array_keys(AnnouncementCategory::TONES))],
            'icon' => ['required', Rule::in(array_keys(AnnouncementCategory::ICONS))],
        ], ['name.unique' => 'There is already a category with that name.']);

        AnnouncementCategory::create([...$data, 'name' => trim($data['name'])]);

        return back()->with('status', 'Category "'.trim($data['name']).'" added.');
    }

    /** New posts start with this category selected. */
    public function makeDefault(AnnouncementCategory $category): RedirectResponse
    {
        DB::transaction(function () use ($category) {
            AnnouncementCategory::query()->update(['is_default' => false]);
            $category->update(['is_default' => true]);
        });

        return back()->with('status', '"'.$category->name.'" is now the default for new posts.');
    }

    public function destroy(AnnouncementCategory $category): RedirectResponse
    {
        if ($category->is_default) {
            return back()->withErrors(['category' => 'Pick another default before removing "'.$category->name.'".']);
        }

        if (Announcement::where('category', $category->name)->exists()) {
            return back()->withErrors(['category' => '"'.$category->name.'" is used by posts. Change or delete those posts first.']);
        }

        $category->delete();

        return back()->with('status', 'Category "'.$category->name.'" removed.');
    }
}
