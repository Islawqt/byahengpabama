<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Complaints from the app: the same rules and limits as Ally on the website.
 * The public only ever sees a ticket's status, never its details or contact.
 */
class ComplaintController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(collect(Complaint::CATEGORIES)
            ->map(fn (string $label, string $key) => ['key' => $key, 'label' => __($label)])->values());
    }

    public function store(Request $request): JsonResponse
    {
        Complaint::pruneOld();

        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(Complaint::CATEGORIES))],
            'bus_number' => ['nullable', 'string', 'max:20'],
            'when' => ['nullable', 'string', 'max:60'],
            'details' => ['required', 'string', 'min:5', 'max:1000'],
            'contact' => ['nullable', 'string', 'max:120'],
        ]);

        // On the shared demo site, contact details are never kept.
        if (config('app.demo')) {
            $data['contact'] = null;
        }
        $complaint = Complaint::create($data + ['locale' => app()->getLocale(), 'status' => 'new']);

        return response()->json(['ticket' => $complaint->ticket], 201);
    }

    public function show(string $ticket): JsonResponse
    {
        $complaint = Complaint::where('ticket', strtoupper(trim($ticket)))->first();
        abort_unless($complaint, 404);

        return response()->json([
            'ticket' => $complaint->ticket,
            'status' => $complaint->status,
            'statusLabel' => __($complaint->statusLabel()),
            'filedAt' => $complaint->created_at->toIso8601String(),
        ]);
    }
}
