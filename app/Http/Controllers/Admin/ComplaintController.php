<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        Complaint::pruneOld(); // no scheduler on shared hosting: tidy up when the list is opened

        $status = array_key_exists($request->query('status'), Complaint::STATUSES) ? $request->query('status') : null;

        return view('admin.complaints', [
            'complaints' => Complaint::query()->when($status, fn ($q) => $q->where('status', $status))->latest()->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => Complaint::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(Complaint::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $complaint->update($data);
        AuditLog::record('complaint.updated', $complaint->ticket.' → '.$data['status']);

        return back()->with('status', "Ticket {$complaint->ticket} updated.");
    }
}
