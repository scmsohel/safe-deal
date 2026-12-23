<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use App\Models\PhoneRequest;
use App\Services\Users\PhoneRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
            'phoneRequest' => PhoneRequest::where('user_id', $request->user()->id)->latest('id')->first(),
        ]);
    }

    public function update(ProfileRequest $request, PhoneRequestService $phones): RedirectResponse
    {
        $data = $request->validated();
        $newPhone = $data['new_phone'] ?? null;
        unset($data['rules'], $data['new_phone']);

        $user = $request->user();
        // forceFill on purpose: only the fields validated above, never is_admin.
        $user->forceFill($data + [
            'rules_accepted_at' => $user->rules_accepted_at ?? now(),
            'profile_completed_at' => $user->profile_completed_at ?? now(),
        ])->save();

        if ($newPhone) {
            $phones->ask($user, $newPhone);

            return redirect()->route('profile.edit')->with('status', __('phone.sent'));
        }

        return redirect()->intended(route('dashboard'))->with('status', __('account.profile_saved'));
    }
}
