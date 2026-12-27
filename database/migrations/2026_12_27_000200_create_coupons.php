<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Coupons take something off the FEE of a deal (never off the price). The admin makes them.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();            // stored in capitals
            $table->string('kind', 8);                       // percent | fixed
            $table->json('tiers');                           // [{"from": 0, "value": 5}, {"from": 1000, "value": 20}]
            $table->unsignedInteger('max_uses')->nullable(); // all people together; empty = no limit
            $table->unsignedInteger('per_user_max')->default(1);
            $table->timestamp('ends_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deal_id')->unique()->constrained()->cascadeOnDelete(); // one coupon per deal
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();           // who typed the code
            $table->unsignedInteger('discount');                                      // taka taken off the fee
            $table->timestamp('released_at')->nullable();                             // the deal ended before payment: the use is given back
            $table->timestamps();
        });

        Schema::table('deals', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('fee_amount')->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code', 40)->nullable()->after('coupon_id');
            $table->unsignedInteger('fee_gross')->nullable()->after('coupon_code');     // the fee before the coupon
            $table->unsignedInteger('fee_discount')->default(0)->after('fee_gross');
        });
    }

    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['coupon_code', 'fee_gross', 'fee_discount']);
        });
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupons');
    }
};
