<?php

namespace App\Http\Controllers\Auth;

use App\Models\AuditLog;
use App\Support\SignOutOtherDevices;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * First login with a temporary password: choose your own.
 */
class ChangePasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.current_password' => 'That is not the temporary password you were given.',
            'password.different' => 'Choose a password different from the temporary one.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        // Sign out other devices that used the temporary password.
        SignOutOtherDevices::run($user, $request);
        AuditLog::record('password.changed');

        return redirect()->route('dashboard')->with('status', __('Your new password is saved.'));
    }
}
