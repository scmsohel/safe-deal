<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Admin restrictions on one person (owner, 2026-12-24): stop buying, stop selling, or a personal selling limit.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('buy_blocked')->default(false)->after('blocked_at');
            $table->boolean('sell_blocked')->default(false)->after('buy_blocked');
            $table->unsignedInteger('sell_max_amount')->nullable()->after('sell_blocked');
            $table->string('restriction_reason', 300)->nullable()->after('sell_max_amount');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['buy_blocked', 'sell_blocked', 'sell_max_amount', 'restriction_reason']);
        });
    }
};
