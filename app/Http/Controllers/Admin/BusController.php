<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusController extends Controller
{
    public function index(): View
    {
        return view('admin.buses', [
            'buses' => Bus::with('latestReport.checkpoint')
                ->withCount('reports')
                ->orderByDesc('is_active')
                ->orderBy('number')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:20', 'unique:buses,number'],
            'plate_number' => ['nullable', 'string', 'max:20', 'unique:buses,plate_number'],
        ]);

        $bus = Bus::create($validated);

        return redirect()->route('admin.buses.index')->with('status', $bus->label().' added.');
    }

    /**
     * Take a bus out of service or put it back. Retired buses keep their
     * report history but no longer appear to inspectors or passengers.
     */
    public function update(Request $request, Bus $bus): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $bus->update($validated);

        return redirect()->route('admin.buses.index')->with('status', $bus->is_active
            ? $bus->label().' is back in service.'
            : $bus->label().' taken out of service.');
    }
}
