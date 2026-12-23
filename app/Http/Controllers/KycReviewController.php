<?php

namespace App\Http\Controllers;

use App\Exceptions\DealException;
use App\Models\KycSubmission;
use App\Services\Kyc\KycService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The admin's side: waiting list, one request with its images, approve or reject. Every action checks is_admin. */
class KycReviewController extends Controller
{
    public function index(Request $request): View
    {
        $this->admin($request);

        return view('kyc.review-index', [
            'pending' => KycSubmission::with('user')->where('status', 'pending')->oldest()->get(),
            'recent' => KycSubmission::with('user')->whereIn('status', ['verified', 'rejected'])->latest('reviewed_at')->limit(30)->get(),
        ]);
    }

    public function show(Request $request, KycSubmission $submission): View
    {
        $this->admin($request);

        return view('kyc.review-show', ['s' => $submission->load('user', 'reviewer')]);
    }

    /** One decrypted image. Never cached, never public. */
    public function image(Request $request, KycSubmission $submission, string $which, KycService $kyc): Response
    {
        $this->admin($request);
        abort_unless(array_key_exists($which, KycSubmission::IMAGES), 404);
        $bytes = $kyc->image($submission, $which);
        abort_if($bytes === null, 404);

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream';
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function approve(Request $request, KycSubmission $submission, KycService $kyc): RedirectResponse
    {
        $this->admin($request);

        return $this->run(fn () => $kyc->approve($request->user(), $submission), __('kyc.approved_flash'));
    }

    public function reject(Request $request, KycSubmission $submission, KycService $kyc): RedirectResponse
    {
        $this->admin($request);

        return $this->run(fn () => $kyc->reject($request->user(), $submission, $request->string('reason')->toString()), __('kyc.rejected_flash'));
    }

    private function run(callable $fn, string $ok): RedirectResponse
    {
        try {
            $fn();
        } catch (DealException $e) {
            return back()->with('error', __('deal.errors.'.$e->reason));
        }

        return redirect()->route('kyc.review')->with('status', $ok);
    }

    private function admin(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 404);
    }
}
