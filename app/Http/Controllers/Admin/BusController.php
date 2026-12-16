<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusClass;
use App\Http\Controllers\Controller;
use App\Models\Bus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'classes' => BusClass::cases(),
            // Reports each day for the last week (the strip at the top).
            'days' => collect(range(6, 0))->map(fn ($n) => today()->subDays($n))->map(fn ($d) => [
                'day' => $d,
                'count' => \App\Models\CheckpointReport::whereBetween('reported_at', [$d, $d->copy()->endOfDay()])->count(),
            ]),
        ]);
    }

    /**
     * Printable QR stickers, one per bus in service. Each code opens the
     * inspector remote with that bus already picked.
     */
    public function qr(): View
    {
        return view('admin.buses-qr', [
            'buses' => Bus::active()->orderBy('number')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'digits:4', 'unique:buses,number'], // Pabama bus numbers have 4 digits (8801)
            'plate_number' => ['nullable', 'string', 'max:20', 'unique:buses,plate_number'],
            'class' => ['required', Rule::enum(BusClass::class)],
        ], [
            'number.digits' => 'Pabama bus numbers have 4 digits, for example 8801.',
        ]);

        $bus = Bus::create($validated);

        return redirect()->route('admin.buses.index')->with('status', $bus->label().' added.');
    }

    /**
     * Edit a bus, or take it out of service / put it back. Retired buses
     * keep their report history but no longer appear to inspectors or
     * passengers.
     */
    public function update(Request $request, Bus $bus): RedirectResponse
    {
        $validated = $request->validateWithBag('bus'.$bus->id, [
            'is_active' => ['sometimes', 'boolean'],
            'plate_number' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('buses', 'plate_number')->ignore($bus)],
            'class' => ['sometimes', Rule::enum(BusClass::class)],
        ]);

        $bus->update($validated);

        $message = match (true) {
            ! array_key_exists('is_active', $validated) => $bus->label().' saved.',
            $bus->is_active => $bus->label().' is back in service.',
            default => $bus->label().' taken out of service.',
        };

        return redirect()->route('admin.buses.index')->with('status', $message);
    }
}
