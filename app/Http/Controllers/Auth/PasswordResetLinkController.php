<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        // Email isn't set up (the mail driver only writes to the log): say so
        // plainly instead of claiming a link was sent.
        if (config('mail.default') === 'log') {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('Email is not set up on this site yet. Ask a ByahengPabama admin to reset your password.')]);
        }

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            // Wrong mail settings: no error page, a clear message instead.
            report($e);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('The reset email could not be sent right now. Ask a ByahengPabama admin to reset your password.')]);
        }

        // The same answer whether or not the email belongs to a staff account,
        // so nobody can use this form to find out who works here.
        if ($status !== Password::RESET_THROTTLED) {
            return back()->with('status', __('If that email belongs to a staff account, a reset link is on its way.'));
        }

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
