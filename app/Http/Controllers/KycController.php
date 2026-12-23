<?php

namespace App\Http\Controllers;

use App\Exceptions\DealException;
use App\Http\Requests\RegisterRequest;
use App\Services\Kyc\KycService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The person's side of the identity check: see the status, send or re-send the documents. */
class KycController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('kyc.show', ['user' => $user, 'last' => $user->kycSubmissions()->latest('id')->first()]);
    }

    public function submit(Request $request, KycService $kyc): RedirectResponse
    {
        $request->merge([
            'phone' => RegisterRequest::cleanPhone((string) $request->input('phone')),
            // NID numbers have 10, 13 or 17 digits. Bangla digits and spaces are fine.
            'nid_number' => RegisterRequest::cleanDigits((string) $request->input('nid_number')),
        ]);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:80'],
            'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'nid_number' => ['required', 'regex:/^(\d{10}|\d{13}|\d{17})$/'],
            'nid_front' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'nid_back' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'selfie' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'confirm' => ['accepted'],
        ], ['birth_date.before_or_equal' => __('kyc.too_young')]);

        try {
            $kyc->submit($request->user(), [
                'full_name' => trim($data['full_name']), 'birth_date' => $data['birth_date'], 'phone' => $data['phone'], 'nid_number' => $data['nid_number'],
            ], $request->file('nid_front'), $request->file('nid_back'), $request->file('selfie'));
        } catch (DealException $e) {
            return back()->with('error', __('deal.errors.'.$e->reason));
        }

        return redirect()->route('kyc.show')->with('status', __('kyc.sent'));
    }
}
