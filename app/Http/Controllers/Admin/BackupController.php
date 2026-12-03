<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\Setup\Backups;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Admin → Backups: back up the database now, download a backup, and see
 * whether the nightly one is running. A backup holds everything (accounts,
 * complaints with contact details), so it's admin-only and every download is
 * written to the activity log.
 */
class BackupController extends Controller
{
    public function index(Backups $backups): View
    {
        $files = collect($backups->all())->map(fn (string $path) => [
            'name' => basename($path),
            'size' => filesize($path) ?: 0,
            'at' => \Illuminate\Support\Carbon::createFromTimestamp(filemtime($path))->timezone(config('app.timezone')),
        ]);
        $newest = $files->first()['at'] ?? null;

        return view('admin.backups', [
            'files' => $files,
            'newest' => $newest,
            'stale' => ! $newest || $newest->lt(now()->subHours(Backups::STALE_HOURS)),
            'keep' => Backups::KEEP,
            'appPath' => base_path(),
        ]);
    }

    public function store(Backups $backups): RedirectResponse
    {
        try {
            $path = $backups->create();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'The backup could not be made. Try again in a minute; if it keeps failing, check the server log.');
        }

        AuditLog::record('backup.created', basename($path));

        return back()->with('status', 'Backup made: '.basename($path).'. Download it to keep a copy off the server.');
    }

    public function download(Backups $backups, string $file): BinaryFileResponse
    {
        // Only a file that is in the list (no paths, no other folders).
        $path = collect($backups->all())->first(fn (string $p) => basename($p) === $file);
        abort_unless($path, 404);

        AuditLog::record('backup.downloaded', $file);

        return response()->download($path, $file, ['Content-Type' => 'application/octet-stream'])
            ->setPrivate();
    }
}
