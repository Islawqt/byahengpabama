<?php

namespace App\Http\Controllers;

use App\Models\BusRoute;
use App\Services\RoadLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * The saved road line of a route, for the passenger map. A separate small
 * file (not part of the page) so the 30-second updates stay light and the
 * phone can keep it in its cache.
 *
 * If a route has no road line yet (the admin never fetched it), the first
 * visitor's map asks the routing service once, so the line follows the road
 * instead of cutting straight between stops. A failed try waits an hour.
 */
class RoadLineController extends Controller
{
    public function __invoke(Request $request, BusRoute $route, RoadLine $roadLine): JsonResponse
    {
        if (empty($route->road_line) && ! app()->runningUnitTests() && Cache::add("road-line-try:{$route->id}", true, 3600)) {
            try {
                $roadLine->refresh($route->load('checkpoints'));
                $route->refresh();
            } catch (\Throwable) {
                // Stays straight for now; the admin can fetch it from Routes & fares.
            }
        }

        $points = $route->road_line ?? [];
        $response = response()->json(['points' => $points]);
        // An empty line is never cached, so the real one shows as soon as it exists.
        if ($points) {
            $response->setEtag(md5(($route->road_line_updated_at?->timestamp ?? 0).'.'.$route->id));
            $response->setPublic()->setMaxAge(3600);
            $response->isNotModified($request);
        } else {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }
}
