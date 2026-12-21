<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Updated at most once a minute while the person uses the site. Drives the online dot and "last seen".
            $table->timestamp('last_seen_at')->nullable()->after('phone_verified_at');
        });

        // How far each person has read each deal chat. Drives the "Seen" mark under messages.
        Schema::create('deal_chat_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_message_id')->default(0);
            $table->timestamp('read_at')->nullable();
            $table->unique(['deal_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_chat_reads');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_seen_at');
        });
    }
};
