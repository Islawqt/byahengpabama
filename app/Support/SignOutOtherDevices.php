<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * After someone changes their own password: end every other session of that
 * account and make old "Keep me logged in" cookies stop working. This device
 * stays signed in.
 */
class SignOutOtherDevices
{
    public static function run(User $user, Request $request): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
    }
}
