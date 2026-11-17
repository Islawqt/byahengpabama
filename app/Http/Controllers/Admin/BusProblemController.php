<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusProblem;
use Illuminate\Http\RedirectResponse;

class BusProblemController extends Controller
{
    /** The bus is running again before anyone reported it at a checkpoint. */
    public function resolve(BusProblem $problem): RedirectResponse
    {
        if (! $problem->resolved_at) {
            $problem->resolve('admin');
        }

        return back()->with('status', $problem->bus->label().' is back on the road.');
    }
}
