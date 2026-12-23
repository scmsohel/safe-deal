<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Services\Users\PhoneRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PhoneRequestController extends Controller
{
    public function store(Request $request, PhoneRequestService $phones): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['phone' => RegisterRequest::cleanPhone((string) $request->input('phone'))]);

        $data = $request->validate([
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/', Rule::notIn([$user->phone]), Rule::unique('users', 'phone')->ignore($user->id)],
        ], [
            'phone.not_in' => __('phone.same'),
            'phone.unique' => __('phone.taken'),
        ]);

        $phones->ask($user, $data['phone']);

        return redirect()->route('profile.edit')->with('status', __('phone.sent'));
    }
}
