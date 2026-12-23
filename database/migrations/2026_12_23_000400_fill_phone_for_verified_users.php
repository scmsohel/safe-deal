<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The Verified seal now needs a mobile number. Members verified earlier without one get the number from their NID request.
        DB::table('kyc_submissions')->where('status', 'verified')->orderByDesc('id')->get(['user_id', 'phone'])
            ->each(function ($s) {
                if (! DB::table('users')->where('phone', $s->phone)->exists()) {
                    DB::table('users')->where('id', $s->user_id)->whereNull('phone')->update(['phone' => $s->phone]);
                }
            });
    }

    public function down(): void {}
};
