<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminUpdates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The admin bell: the list (asked every minute while an admin page is open) and "Mark all as seen". */
class UpdatesController extends Controller
{
    public function index(Request $request): JsonResponse|Response
    {
        $updates = AdminUpdates::for($request->user());

        // Nothing changed since the last check: send almost nothing back.
        if ($request->query('v') === $updates['version']) {
            return response()->noContent();
        }

        return response()->json($updates)->header('Cache-Control', 'no-store');
    }

    public function seen(Request $request): JsonResponse
    {
        $request->user()->forceFill(['notifications_seen_at' => now()])->save();

        return response()->json(AdminUpdates::for($request->user()))->header('Cache-Control', 'no-store');
    }
}
