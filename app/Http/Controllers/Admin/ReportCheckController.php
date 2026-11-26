<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CheckpointReport;
use Illuminate\Http\RedirectResponse;

/** Flagged reports: an admin keeps them, or voids a wrong one (kept in the activity log). */
class ReportCheckController extends Controller
{
    public function keep(CheckpointReport $report): RedirectResponse
    {
        $report->update(['flag' => null]);
        AuditLog::record('report.kept', $report->bus->label().' at '.$report->checkpoint->name);

        return back()->with('status', 'Report kept.');
    }

    public function void(CheckpointReport $report): RedirectResponse
    {
        $label = $report->bus->label().' at '.$report->checkpoint->name.', '.$report->reported_at->format('M j g:i A').' by '.($report->inspector?->name ?? 'deleted account');
        $report->delete();
        AuditLog::record('report.voided', $label);

        return back()->with('status', 'Report voided. It is listed under Activity.');
    }
}
