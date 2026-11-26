<?php

namespace App\Http\Controllers;

use App\Models\BusRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The saved road line of a route, for the passenger map. A separate small
 * file (not part of the page) so the 30-second updates stay light and the
 * phone can keep it in its cache.
 */
class RoadLineController extends Controller
{
    public function __invoke(Request $request, BusRoute $route): JsonResponse
    {
        $response = response()->json(['points' => $route->road_line ?? []]);
        $response->setEtag(md5(($route->road_line_updated_at?->timestamp ?? 0).'.'.$route->id));
        $response->setPublic()->setMaxAge(3600);
        $response->isNotModified($request);

        return $response;
    }
}
