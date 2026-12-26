<?php

namespace App\Services\Users;

use App\Models\PhoneRequest;
use App\Models\User;
use App\Services\Telegram\AdminAlerts;
use Illuminate\Support\Facades\DB;

/** Adding or changing a mobile number goes through the admin. Each method returns false when nothing was changed. */
class PhoneRequestService
{
    /** One waiting request per member: sending again replaces the number that is waiting. */
    public function ask(User $user, string $phone): void
    {
        $request = PhoneRequest::updateOrCreate(
            ['user_id' => $user->id, 'status' => 'pending'],
            ['phone' => $phone, 'old_phone' => $user->phone],
        );
        app(AdminAlerts::class)->phoneAsked($user, $request);
    }

    /** False when the request is already decided or another account took the number meanwhile. */
    public function approve(User $admin, PhoneRequest $request): bool
    {
        return DB::transaction(function () use ($admin, $request) {
            $r = PhoneRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'pending' || User::where('phone', $r->phone)->whereKeyNot($r->user_id)->exists()) {
                return false;
            }
            // phone_verified_at gives the blue Verified seal and is not set here; it belonged to the old number.
            $r->user->forceFill(['phone' => $r->phone, 'phone_verified_at' => null])->save();
            $r->update(['status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
            app(AdminAlerts::class)->phoneDecided($admin, $r, 'approved', null);

            return true;
        });
    }

    public function reject(User $admin, PhoneRequest $request, string $reason): bool
    {
        return DB::transaction(function () use ($admin, $request, $reason) {
            $r = PhoneRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'pending') {
                return false;
            }
            $r->update(['status' => 'rejected', 'reject_reason' => $reason, 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
            app(AdminAlerts::class)->phoneDecided($admin, $r, 'rejected', $reason);

            return true;
        });
    }
}
