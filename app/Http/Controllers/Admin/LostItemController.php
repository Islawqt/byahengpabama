<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LostItemReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin › Lost items: reports from the "Lost something?" form. Staff call the
 * passenger and move each report from Looking to Found to Claimed.
 */
class LostItemController extends Controller
{
    public function index(Request $request): View
    {
        LostItemReport::pruneOld(); // no scheduler on shared hosting: tidy up when the list is opened

        $status = array_key_exists((string) $request->query('status'), LostItemReport::STATUSES) ? $request->query('status') : 'looking';

        return view('admin.lost-items', [
            'reports' => LostItemReport::query()->with(['route.checkpoints', 'bus'])->where('status', $status)->latest()->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => LostItemReport::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function update(Request $request, LostItemReport $lostItem): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(LostItemReport::STATUSES))]]);
        $lostItem->update($data);
        AuditLog::record('lost_item.updated', $lostItem->ticket.' → '.$data['status']);

        return back()->with('status', "Ticket {$lostItem->ticket} marked {$lostItem->statusLabel()}.");
    }
}
