<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckpointController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('checkpoint', [
            'code' => ['required', 'string', 'max:10', 'alpha_num', 'unique:checkpoints,code'],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $checkpoint = Checkpoint::create($validated);

        return redirect()->route('admin.routes')->with('status', "Checkpoint {$checkpoint->name} added. Add it to a route's stops to use it.");
    }

    public function update(Request $request, Checkpoint $checkpoint): RedirectResponse
    {
        $validated = $request->validateWithBag('checkpoint'.$checkpoint->id, [
            'name' => ['required', 'string', 'max:120', Rule::unique('checkpoints', 'name')->ignore($checkpoint)],
            'location' => ['nullable', 'string', 'max:255'],
            // Pasted from Google Maps: right-click the place, click the numbers.
            'pin' => ['nullable', 'string', 'regex:/^\s*-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$/'],
            'hotlines' => ['nullable', 'array'],
            'hotlines.*' => ['nullable', 'string', 'max:60', 'regex:/^[0-9+()\-\s\/]*$/'],
        ], [
            'pin.regex' => 'Paste the map pin as two numbers, like 7.93090, 125.09817.',
            'hotlines.*.regex' => 'Use only numbers, spaces, +, - and ( ).',
        ]);
        // Only the known kinds, and only numbers someone actually entered.
        $validated['hotlines'] = array_filter(array_intersect_key($validated['hotlines'] ?? [], Checkpoint::HOTLINES), 'filled') ?: null;

        [$lat, $lng] = filled($validated['pin'] ?? null) ? array_map('floatval', explode(',', $validated['pin'])) : [null, null];
        unset($validated['pin']);
        $checkpoint->update($validated + ['latitude' => $lat, 'longitude' => $lng]);

        return redirect()->route('admin.routes')->with('status', "Checkpoint {$checkpoint->name} saved.");
    }
}
