<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('kyc_status', 10)->default('none');   // none, pending, verified, rejected
            $table->timestamp('kyc_verified_at')->nullable();
        });

        Schema::create('kyc_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('pending');    // pending, verified, rejected
            $table->string('full_name', 80);
            $table->date('birth_date');
            $table->string('phone', 11);
            // Encrypted image files in private storage (never in public/). Emptied by the purge command.
            $table->string('nid_front_path')->nullable();
            $table->string('nid_back_path')->nullable();
            $table->string('selfie_path')->nullable();
            $table->text('reject_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('files_purged_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_submissions');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['kyc_status', 'kyc_verified_at']);
        });
    }
};
