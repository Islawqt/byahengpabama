<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Services\BusPosition;
use App\Services\BusTracker;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(BusTracker $tracker): View
    {
        $positions = $tracker->positions();
        $today = CheckpointReport::where('reported_at', '>=', today());

        return view('admin.dashboard', [
            'positions' => $positions,
            'stats' => [
                'active_buses' => Bus::active()->count(),
                'on_the_road' => $positions->where('status', BusPosition::IN_TRANSIT)->count(),
                'checkpoints' => Checkpoint::count(),
                'reports_today' => (clone $today)->count(),
                'inspectors_today' => (clone $today)->distinct()->count('user_id'),
            ],
            'recent' => CheckpointReport::with(['bus', 'checkpoint', 'inspector', 'busRoute'])
                ->latest('reported_at')
                ->limit(10)
                ->get(),
        ]);
    }
}
