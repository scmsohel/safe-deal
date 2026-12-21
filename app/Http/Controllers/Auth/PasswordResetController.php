<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    public function __construct(private PasswordResetService $reset) {}

    public function showForgot(): View
    {
        return view('auth.forgot');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = strtolower(trim($data['email']));

        $this->reset->sendCode($email);

        // Same answer whether the email has an account or not.
        return redirect()->route('password.reset')->with(['status' => __('account.reset_sent'), 'reset_email' => $email]);
    }

    public function showReset(Request $request): View
    {
        return view('auth.reset', ['email' => old('email', session('reset_email', ''))]);
    }

    public function reset(Request $request): RedirectResponse
    {
        // Bangla digits are fine: ০১২৩৪৫ becomes 012345.
        $request->merge(['code' => RegisterRequest::cleanPhone((string) $request->input('code'))]);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', Password::min(8)->max(64), 'confirmed'],
        ]);

        if (! $this->reset->reset($data['email'], $data['code'], $data['password'])) {
            return back()->withInput($request->only('email'))->withErrors(['code' => __('account.reset_bad_code')]);
        }

        return redirect()->route('login')->with('status', __('account.reset_done'));
    }
}
