<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            // The NID number is never stored as plain text. nid_number_enc is encrypted with the app key (the admin reads it on the review page,
            // and it is emptied by the purge). nid_hash is a keyed hash, only used to see that one NID is not used by two accounts.
            $table->text('nid_number_enc')->nullable();
            $table->string('nid_hash', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->dropColumn(['nid_number_enc', 'nid_hash']);
        });
    }
};
