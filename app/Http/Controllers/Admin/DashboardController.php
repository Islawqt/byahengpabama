<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\Complaint;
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
            'newComplaints' => Complaint::where('status', 'new')->count(),
            // Reports sent after the inspector was asked "Is this the right bus?".
            'flagged' => CheckpointReport::with(['bus', 'checkpoint', 'inspector'])->whereNotNull('flag')->where('reported_at', '>=', now()->subDays(3))->latest('reported_at')->get(),
            'stats' => [
                'active_buses' => Bus::active()->count(),
                'on_the_road' => $positions->filter->isOnRoad()->count(),
                'stopped' => $positions->filter->isStopped()->count(),
                'delayed' => $positions->where('status', BusPosition::DELAYED)->count(),
                'checkpoints' => Checkpoint::count(),
                'reports_today' => (clone $today)->count(),
                'inspectors_today' => (clone $today)->distinct()->count('user_id'),
            ],
            'recent' => $recent = CheckpointReport::with(['bus', 'checkpoint', 'inspector', 'busRoute'])
                ->latest('reported_at')
                ->limit(10)
                ->get(),
            // Changes when a report arrives or a status changes; the "5m ago"
            // times make it change once a minute too.
            'version' => md5(json_encode([$recent->first()?->id, $positions->map(fn (BusPosition $p) => [$p->bus->id, $p->status])->all(), now()->format('H:i')])),
        ]);
    }
}
