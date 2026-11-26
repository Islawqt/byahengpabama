<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        return view('admin.accounts', [
            'users' => User::withCount('checkpointReports')
                ->orderBy('role')
                ->orderBy('name')
                ->get(),
            'roles' => Role::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Accounts are made by an admin for a known person, so the email
        // does not need to go through verification. The password is a
        // temporary one: they must choose their own at first login.
        $user = User::forceCreate($validated + [
            'email_verified_at' => now(),
            'must_change_password' => true,
        ]);

        AuditLog::record('account.created', $user->email.' ('.$user->role->value.')');

        return redirect()->route('admin.accounts.index')
            ->with('status', $user->role->label().' account created for '.$user->name.'. Give them the temporary password; they will choose their own when they first log in.');
    }

    /**
     * Email isn't set up offline, so admins reset forgotten passwords here.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['account' => 'Change your own password under Profile.']);
        }

        $validated = $request->validateWithBag('reset'.$user->id, [
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => true,
            'remember_token' => null,
        ])->save();

        // Sign them out everywhere, so the old password stops working at once.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        AuditLog::record('account.password_reset', $user->email);

        return redirect()->route('admin.accounts.index')
            ->with('status', "Temporary password set for {$user->name}. They must choose their own at next login.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['account' => 'You cannot delete your own account.']);
        }

        if ($user->isAdmin() && User::where('role', Role::Admin)->count() <= 1) {
            return back()->withErrors(['account' => 'You cannot delete the last admin account.']);
        }

        // Their reports, posts and fare schedules are kept (the link to the
        // account becomes empty).
        $user->delete();
        AuditLog::record('account.deleted', $user->email);

        return redirect()->route('admin.accounts.index')
            ->with('status', 'Account for '.$user->name.' deleted.');
    }
}
