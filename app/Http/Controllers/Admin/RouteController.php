<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Services\FareCalculator;
use Illuminate\View\View;

class RouteController extends Controller
{
    public function __invoke(FareCalculator $fares): View
    {
        return view('admin.routes', [
            'routes' => BusRoute::with('checkpoints')->orderBy('id')->get(),
            'fares' => $fares,
        ]);
    }
}
