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
            'buses' => Bus::active()->get(['id', 'number'])->sortBy('number', SORT_NATURAL)->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        LostItemReport::pruneOld();

        $data = $request->validate([
            'item' => ['required', Rule::in(array_keys(LostItemReport::ITEMS))],
            'bus_route_id' => ['required', 'integer', Rule::exists('bus_routes', 'id')],
            'time_of_day' => ['required', Rule::in(array_keys(LostItemReport::TIMES))],
            'bus_id' => ['nullable', 'integer', Rule::exists('buses', 'id')],
            'description' => ['required', 'string', 'min:3', 'max:500'],
            // Philippine mobile or landline: digits, spaces, + and dashes, 7 to 13 digits.
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[\d\s-]{7,20}$/'],
            // A hidden field people never see: bots that fill every box are turned away.
            'website' => ['prohibited'],
        ], [
            'item.required' => __('Pick what you lost.'),
            'bus_route_id.required' => __('Pick the direction of your trip.'),
            'time_of_day.required' => __('Pick the time of your trip.'),
            'description.required' => __('Describe the item so staff can recognize it.'),
            'description.min' => __('Describe the item so staff can recognize it.'),
            'phone.required' => __('Enter your phone number so staff can call you.'),
            'phone.regex' => __('Enter a phone number, for example 0917 123 4567.'),
        ]);
        unset($data['website']);

        // On the shared demo site, phone numbers are never kept.
        if (config('app.demo')) {
            $data['phone'] = null;
        }

        // The same report sent twice (double tap, weak signal): one ticket.
        $same = LostItemReport::where('description', $data['description'])->where('phone', $data['phone'])
            ->where('created_at', '>=', now()->subMinutes(10))->first();

        $report = $same ?? LostItemReport::create($data + ['locale' => app()->getLocale(), 'status' => 'looking']);

        return redirect()->route('lost.sent')->with('lost_ticket', $report->ticket);
    }

    public function sent(Request $request): View|RedirectResponse
    {
        $ticket = $request->session()->get('lost_ticket');

        return $ticket ? view('lost.sent', ['ticket' => $ticket]) : redirect()->route('lost.create');
    }
}
