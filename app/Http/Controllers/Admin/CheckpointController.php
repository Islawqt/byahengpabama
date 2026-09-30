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
        ]);

        $checkpoint->update($validated);

        return redirect()->route('admin.routes')->with('status', "Checkpoint {$checkpoint->name} saved.");
    }
}
