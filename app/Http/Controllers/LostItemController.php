<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\LostItemReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Lost something?": a passenger reports an item left on a bus, one question
 * per step, and gets a ticket (LF-…) to check with Ally.
 */
class LostItemController extends Controller
{
    public function create(): View
    {
        return view('lost.create', [
            'routes' => BusRoute::query()->orderBy('id')->get(),
            // Numbers only? Then phones show the number pad.
            'numericBuses' => Bus::active()->pluck('number')->every(fn ($n) => ctype_digit((string) $n)),
            // Checked on the phone as the passenger types: is this a Pabama bus? (Bus numbers are public.)
            'busList' => Bus::active()->get(['number', 'class'])->mapWithKeys(fn (Bus $b) => [strtoupper((string) $b->number) => __($b->class->label())]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        LostItemReport::pruneOld();

        $data = $request->validate([
            'item' => ['required', Rule::in(array_keys(LostItemReport::ITEMS))],
            'bus_route_id' => ['required', 'integer', Rule::exists('bus_routes', 'id')],
            'time_of_day' => ['required', Rule::in(array_keys(LostItemReport::TIMES))],
            'bus_number' => ['nullable', 'string', 'max:20', 'regex:/^[#\pL\d\s-]+$/u'],
            'description' => ['required', 'string', 'min:3', 'max:500'],
            'contact_type' => ['required', Rule::in(['phone', 'email'])],
            'phone' => ['exclude_unless:contact_type,phone', 'required', 'string', 'max:20'],
            'email' => ['exclude_unless:contact_type,email', 'required', 'email:filter', 'max:120'],
            // A hidden field people never see: bots that fill every box are turned away.
            'website' => ['prohibited'],
        ], [
            'item.required' => __('Pick what you lost.'),
            'bus_route_id.required' => __('Pick the direction of your trip.'),
            'time_of_day.required' => __('Pick the time of your trip.'),
            'description.required' => __('Describe the item so staff can recognize it.'),
            'description.min' => __('Describe the item so staff can recognize it.'),
            'phone.required' => __('Enter your mobile number so staff can reach you.'),
            'email.required' => __('Enter your email so staff can reach you.'),
            'email.email' => __('Enter an email, for example juan@gmail.com.'),
            'bus_number.regex' => __('Type only the bus number, for example 8801.'),
        ]);

        if ($data['contact_type'] === 'phone') {
            $phone = LostItemReport::normalizePhone($data['phone']);
            if ($phone === null) {
                return back()->withInput()->withErrors(['phone' => __('Enter a mobile number, for example 0917 123 4567.')]);
            }
            $data['contact'] = $phone;
        } else {
            $data['contact'] = mb_strtolower(trim($data['email']));
        }
        unset($data['website'], $data['phone'], $data['email'], $data['contact_type']);

        // Keep the number as typed; link the bus when one has that number.
        $data['bus_number'] = LostItemReport::normalizeBusNumber($data['bus_number'] ?? null);
        $data['bus_id'] = $data['bus_number'] ? Bus::where('number', $data['bus_number'])->value('id') : null;

        // On the shared demo site, contact details are never kept.
        if (config('app.demo')) {
            $data['contact'] = null;
        }

        // The same report sent twice (double tap, weak signal): one ticket.
        $same = LostItemReport::where('description', $data['description'])->where('contact', $data['contact'])
            ->where('created_at', '>=', now()->subMinutes(10))->first();

        $report = $same ?? LostItemReport::create($data + ['locale' => app()->getLocale(), 'status' => 'looking']);

        return redirect()->route('lost.sent')->with('lost_ticket', $report->ticket);
    }

    public function sent(Request $request): View|RedirectResponse
    {
        $report = LostItemReport::with('route.checkpoints')->firstWhere('ticket', (string) $request->session()->get('lost_ticket'));

        return $report ? view('lost.sent', ['report' => $report]) : redirect()->route('lost.create');
    }
}
