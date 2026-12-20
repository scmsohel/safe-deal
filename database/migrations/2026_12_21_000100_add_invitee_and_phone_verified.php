<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            // Set when the creator picks a person by username. Only that person may open and accept the invitation.
            $table->foreignId('invitee_id')->nullable()->after('seller_id')->constrained('users');
        });

        Schema::table('users', function (Blueprint $table) {
            // Filled by phone verification (postponed). The "Verified" badge shows only when this is set.
            $table->timestamp('phone_verified_at')->nullable()->after('profile_completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invitee_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone_verified_at');
        });
    }
};
