<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\View\View;

/** Who did what: sign-ins, account and complaint changes, voided reports. */
class ActivityController extends Controller
{
    public const LABELS = [
        'login' => 'Signed in',
        'login.failed' => 'Failed sign-in',
        'password.changed' => 'Changed own password',
        'account.created' => 'Created account',
        'account.password_reset' => 'Reset password',
        'account.deleted' => 'Deleted account',
        'complaint.updated' => 'Updated complaint',
        'report.undone' => 'Undid own report',
        'report.voided' => 'Voided report',
        'report.kept' => 'Kept flagged report',
        'report.flagged' => 'Sent a report after the check',
        'demo.blocked' => 'Blocked on the demo',
        'backup.created' => 'Made a backup',
        'device.created' => 'Added a GPS device',
        'device.linked' => 'Linked a GPS device to a bus',
        'device.key' => 'Made a new GPS device key',
        'device.removed' => 'Removed a GPS device',
        'backup.downloaded' => 'Downloaded a backup',
    ];

    public function __invoke(): View
    {
        return view('admin.activity', [
            'logs' => AuditLog::latest('id')->paginate(50),
        ]);
    }
}
