<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 20)->nullable()->unique()->after('name');
            $table->string('district', 40)->nullable()->after('avatar_url');
            $table->string('facebook_url', 255)->nullable()->after('district');
            $table->string('payout_method', 10)->nullable()->after('facebook_url');
            $table->string('payout_number', 11)->nullable()->after('payout_method');
            $table->timestamp('rules_accepted_at')->nullable()->after('payout_number');
            $table->timestamp('profile_completed_at')->nullable()->after('rules_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'district', 'facebook_url', 'payout_method', 'payout_number', 'rules_accepted_at', 'profile_completed_at']);
        });
    }
};
