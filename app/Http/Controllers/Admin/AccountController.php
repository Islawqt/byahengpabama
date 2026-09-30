<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        // does not need to go through verification.
        $user = User::forceCreate($validated + ['email_verified_at' => now()]);

        return redirect()->route('admin.accounts.index')
            ->with('status', $user->role->label().' account created for '.$user->name.'.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['account' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return redirect()->route('admin.accounts.index')
            ->with('status', 'Account for '.$user->name.' deleted.');
    }
}
