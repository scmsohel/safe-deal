<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable()->after('is_admin');
        });

        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();            // used in links, never the plain id
            $table->foreignId('creator_id')->constrained('users');
            $table->foreignId('buyer_id')->nullable()->constrained('users');
            $table->foreignId('seller_id')->nullable()->constrained('users');
            $table->string('title', 120);
            $table->string('category', 30);
            $table->text('description');
            $table->text('terms');
            $table->unsignedInteger('amount');               // whole taka
            $table->unsignedInteger('fee_amount')->default(0);
            // Copied from the settings when the deal is created. Never changed by later settings.
            $table->unsignedSmallInteger('pay_hours');
            $table->unsignedSmallInteger('verify_hours');
            $table->unsignedSmallInteger('deliver_hours');
            $table->unsignedSmallInteger('check_hours');
            $table->unsignedTinyInteger('max_revisions');
            $table->unsignedTinyInteger('revisions_used')->default(0);
            $table->string('state', 20);
            $table->timestamp('due_at')->nullable();
            $table->timestamp('state_changed_at');
            $table->timestamp('invite_expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['state', 'due_at']);
            $table->index('buyer_id');
            $table->index('seller_id');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained();
            $table->string('method', 10);
            $table->string('from_number', 11);
            // A TrxID can be used once in the whole system. The unique index is the real guard.
            // When the admin says "not received" the id moves to rejected_trx_id so it can be tried again.
            $table->string('trx_id', 40)->nullable()->unique();
            $table->string('rejected_trx_id', 40)->nullable();
            $table->string('status', 12);                    // submitted, verified, rejected
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained();
            $table->string('type', 16);                      // seller_payout, buyer_refund
            $table->string('method', 10);
            $table->string('to_number', 11);
            $table->unsignedInteger('amount');
            $table->string('trx_id', 40)->unique();
            $table->foreignId('paid_by')->constrained('users');
            $table->timestamp('paid_at');
            $table->timestamps();

            $table->unique(['deal_id', 'type']);
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('deal_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('deal_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained();
            $table->foreignId('actor_id')->nullable()->constrained('users');   // null = the system
            $table->string('event', 40);
            $table->string('from_state', 20)->nullable();
            $table->string('to_state', 20)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at');

            $table->index(['deal_id', 'created_at']);
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained();
            $table->foreignId('rater_id')->constrained('users');
            $table->foreignId('ratee_id')->constrained('users');
            $table->unsignedTinyInteger('stars');
            $table->text('comment')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            $table->unique(['deal_id', 'rater_id']);
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained();
            $table->foreignId('reporter_id')->constrained('users');
            $table->text('reason');
            $table->foreignId('handled_by')->nullable()->constrained('users');
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reports', 'ratings', 'deal_events', 'deal_messages', 'deliveries', 'payouts', 'payments', 'deals'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('blocked_at');
        });
    }
};
