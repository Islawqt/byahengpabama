<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\BusProblem;
use App\Models\BusRoute;
use App\Models\CheckpointReport;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InspectorController extends Controller
{
    public function create(Request $request): View
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        $user = $request->user();

        $recent = $user->checkpointReports()
            ->with(['bus', 'checkpoint'])
            ->where('reported_at', '>=', today())
            ->latest('reported_at')
            ->limit(10)
            ->get();

        return view('inspector', [
            'buses' => $buses = Bus::active()->with(['latestReport.checkpoint', 'openProblem'])->orderBy('number')->get(),
            // Opened from a bus's QR sticker (/inspector?bus=101): that bus is picked.
            'scannedBusId' => $buses->firstWhere('number', (string) $request->query('bus'))?->id,
            'routes' => $routes,
            // Every route runs the same corridor, so the first one's order is
            // used for the checkpoint buttons.
            'checkpoints' => $routes->first()?->checkpoints ?? collect(),
            // Inspectors are usually posted at one checkpoint, so preselect
            // the one they last sent a report from (newest saved, not newest time).
            'defaultCheckpointId' => (int) old('checkpoint_id', $user->checkpointReports()->latest('id')->value('checkpoint_id')),
            'recent' => $recent,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bus_id' => ['required', Rule::exists('buses', 'id')->where('is_active', true)],
            'bus_route_id' => ['required', 'exists:bus_routes,id'],
            'checkpoint_id' => ['required', 'exists:checkpoints,id'],
        ], [
            'checkpoint_id.required' => 'Pick the checkpoint the bus passed.',
        ]);

        $bus = Bus::findOrFail($validated['bus_id']);
        $route = BusRoute::with('checkpoints')->findOrFail($validated['bus_route_id']);
        $checkpoint = $route->stop((int) $validated['checkpoint_id']);

        if (! $checkpoint) {
            return back()->withInput()->withErrors([
                'checkpoint_id' => 'That checkpoint is not on the '.$route->name.' route.',
            ]);
        }

        $message = $bus->label().' marked at '.$checkpoint->name.'.';

        $duplicate = CheckpointReport::where('bus_id', $bus->id)
            ->where('checkpoint_id', $checkpoint->id)
            ->where('bus_route_id', $route->id)
            ->where('reported_at', '>=', now()->subMinutes(app(Settings::class)->get('reports.duplicate_minutes')))
            ->exists();

        if ($duplicate) {
            $message = $bus->label().' was already marked at '.$checkpoint->name.' a moment ago.';
        } else {
            $request->user()->checkpointReports()->create([
                'bus_id' => $bus->id,
                'bus_route_id' => $route->id,
                'checkpoint_id' => $checkpoint->id,
                'reported_at' => now(),
            ]);
        }

        return redirect()->route('inspector')->with('status', $message);
    }

    /**
     * The bus stopped on the road: passengers see it as Stopped, not as the
     * next bus. It clears by itself when the bus is reported again.
     */
    public function problem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bus_id' => ['required', Rule::exists('buses', 'id')->where('is_active', true)],
            'kind' => ['required', Rule::in(array_keys(BusProblem::KINDS))],
            'checkpoint_id' => ['nullable', 'exists:checkpoints,id'],
        ], [
            'bus_id.required' => 'Pick the bus that has the problem.',
        ]);

        $bus = Bus::findOrFail($validated['bus_id']);
        $open = $bus->problems()->open()->latest('reported_at')->first();

        if ($open) {
            $open->update(['kind' => $validated['kind']]);
        } else {
            $bus->problems()->create([
                'user_id' => $request->user()->id,
                'kind' => $validated['kind'],
                'checkpoint_id' => $validated['checkpoint_id'] ?? null,
                'reported_at' => now(),
            ]);
        }

        return redirect()->route('inspector')->with('status', $bus->label().' marked Stopped: '.BusProblem::KINDS[$validated['kind']].'.');
    }
}
