<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusProblem;
use App\Models\Complaint;
use App\Models\LostItemReport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Notes in Activity that an admin forwarded something (the message itself goes through their own app). */
class ForwardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['complaint', 'lost', 'problem'])],
            'id' => ['required', 'integer'],
            'to' => ['required', Rule::in(['hr', 'mechanic'])],
            'via' => ['required', Rule::in(['email', 'text', 'call'])],
        ]);

        $what = match ($data['kind']) {
            'complaint' => Complaint::find($data['id'])?->ticket,
            'lost' => LostItemReport::find($data['id'])?->ticket,
            'problem' => ($p = BusProblem::with('bus')->find($data['id'])) ? 'Bus '.$p->bus?->number.' problem' : null,
        };
        abort_unless($what, 404);

        AuditLog::record('forwarded', $what.' → '.($data['to'] === 'hr' ? 'HR' : 'Mechanic').' by '.$data['via']);

        return response()->noContent();
    }
}
