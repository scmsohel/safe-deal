<?php

namespace App\Http\Controllers;

use App\Models\PhoneRequest;
use App\Services\Users\PhoneRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The admin's side of mobile number requests. Every action checks is_admin. */
class PhoneReviewController extends Controller
{
    public function index(Request $request): View
    {
        $this->admin($request);

        return view('account.phone-review', [
            'pending' => PhoneRequest::with('user')->where('status', 'pending')->oldest()->get(),
            'recent' => PhoneRequest::with('user')->whereIn('status', ['approved', 'rejected'])->latest('reviewed_at')->latest('id')->limit(30)->get(),
        ]);
    }

    public function approve(Request $request, PhoneRequest $phoneRequest, PhoneRequestService $phones): RedirectResponse
    {
        $this->admin($request);

        return $phones->approve($request->user(), $phoneRequest)
            ? back()->with('status', __('phone.approved_flash'))
            : back()->with('error', __('phone.cannot'));
    }

    public function reject(Request $request, PhoneRequest $phoneRequest, PhoneRequestService $phones): RedirectResponse
    {
        $this->admin($request);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];

        return $phones->reject($request->user(), $phoneRequest, $reason)
            ? back()->with('status', __('phone.rejected_flash'))
            : back()->with('error', __('phone.cannot'));
    }

    private function admin(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 404);
    }
}
