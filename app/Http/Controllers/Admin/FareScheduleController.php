<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusClass;
use App\Enums\FareRounding;
use App\Http\Controllers\Controller;
use App\Models\FareSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Fares are entered by hand from the LTFRB memorandum. A new fare is a new
 * schedule with its own effective date; old ones stay as history.
 */
class FareScheduleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('fare', [
            'bus_class' => ['required', Rule::enum(BusClass::class)],
            'base_fare' => ['required', 'numeric', 'min:0', 'max:9999'],
            'base_km' => ['required', 'numeric', 'min:0', 'max:999'],
            'rate_per_succeeding_km' => ['required', 'numeric', 'min:0', 'max:999'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'rounding' => ['required', Rule::enum(FareRounding::class)],
            'source_reference' => ['required', 'string', 'max:255'],
            'effective_date' => ['required', 'date', Rule::unique('fare_schedules')->where('bus_class', $request->input('bus_class'))],
            'valid_until' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'official_pdf_url' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'valid_until.after_or_equal' => 'The end date must be on or after the effective date.',
            'effective_date.unique' => 'There is already a fare for this bus class starting on that date.',
        ]);

        $validated['discount_rate'] = round($validated['discount_percent'] / 100, 3);
        unset($validated['discount_percent']);

        $schedule = FareSchedule::create($validated + ['created_by' => $request->user()->id]);

        $when = $schedule->effective_date->isFuture() ? 'from '.$schedule->effective_date->format('M j, Y') : 'now';

        return redirect()->route('admin.routes')->with('status', "{$schedule->bus_class->label()} fare saved; it applies {$when}.");
    }

    public function destroy(FareSchedule $fareSchedule): RedirectResponse
    {
        $fareSchedule->delete();

        return redirect()->route('admin.routes')->with('status', 'Fare schedule removed.');
    }
}
