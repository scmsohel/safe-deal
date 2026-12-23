<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            // Who pays the fee: buyer, seller or split (50/50). Set when the deal is made, locked when the other side accepts.
            // Deals made before this column keep the old rule: the seller pays.
            $table->string('fee_payer', 8)->default('seller')->after('fee_amount');
        });
    }

    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->dropColumn('fee_payer');
        });
    }
};
