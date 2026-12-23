<?php

namespace App\Http\Controllers;

use App\Services\Auth\AccountPasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Set a password (people who came with Google have none) or change the one they have. */
class AccountPasswordController extends Controller
{
    public function update(Request $request, AccountPasswordService $service): RedirectResponse
    {
        $user = $request->user();
        $hasPassword = $user->password !== null;

        $request->validateWithBag('password', [
            'current_password' => $hasPassword ? ['required', 'string', 'max:200'] : ['nullable'],
            'password' => ['required', 'string', Password::min(8)->max(64), 'confirmed'],
        ]);

        $result = $service->change($user, $hasPassword ? (string) $request->input('current_password') : null, (string) $request->input('password'), $request->ip());

        if ($result === 'too_many') {
            return back()->withErrors(['current_password' => __('account.pw_too_many')], 'password');
        }
        if ($result === 'wrong_current') {
            return back()->withErrors(['current_password' => __('account.pw_current_wrong')], 'password');
        }

        return redirect()->route('profile.edit')->with('status', __($hasPassword ? 'account.pw_saved_change' : 'account.pw_saved_set'));
    }
}
