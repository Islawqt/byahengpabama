<?php

namespace App\Http\Controllers\Auth;

use App\Models\AuditLog;
use App\Support\SignOutOtherDevices;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);
        // Other phones and browsers signed in to this account are signed out.
        SignOutOtherDevices::run($request->user(), $request);
        AuditLog::record('password.changed');

        return back()->with('status', 'password-updated');
    }
}
