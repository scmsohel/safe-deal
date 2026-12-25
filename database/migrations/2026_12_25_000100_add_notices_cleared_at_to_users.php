<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Clear all" in the bell: deal news older than this time is hidden for this member.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('notices_cleared_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notices_cleared_at');
        });
    }
};
