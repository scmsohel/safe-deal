<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\Auth\ManualAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ManualAuthController extends Controller
{
    public function __construct(private ManualAuthService $auth) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        if (! $this->auth->attempt($data['identifier'], $data['password'], $request->boolean('remember'), (string) $request->ip())) {
            return back()->withInput($request->only('identifier'))->withErrors(['identifier' => __('account.login_wrong')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        try {
            app(\App\Services\Settings\Maintenance::class)->assertOpen('signups');
        } catch (\App\Exceptions\DealException $e) {
            return back()->withInput()->with($e->flash());
        }

        $user = $this->auth->register($request->validated());

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        // The profile form (district, number to receive money, rules) is the next step.
        return redirect()->route('profile.edit')->with('status', __('account.registered'));
    }
}
