<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The hosted demo shares one admin login with evaluators. There, nobody may
 * change passwords, accounts or settings, so the team cannot be locked out
 * and the demo stays usable. Everything else (bulletins, fares, reports)
 * still works and is put back by the nightly demo reset.
 */
class DemoGuard
{
    public const BLOCKED = [
        'password.update', 'password.change.update', 'profile.update', 'profile.avatar', 'profile.avatar.destroy',
        'admin.accounts.store', 'admin.accounts.destroy', 'admin.accounts.password',
        'admin.settings.update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.demo') && ! $request->isMethodSafe() && in_array($request->route()?->getName(), self::BLOCKED, true)) {
            AuditLog::record('demo.blocked', $request->route()->getName());

            return back()->with('status', __('Not available on the demo site. Passwords, accounts and settings stay as they are for everyone.'));
        }

        return $next($request);
    }
}
