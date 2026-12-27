<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A buyer or seller rates Safe Deal itself (the website and the admin's work) after a deal is done. One per person per deal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('stars', 2, 1);
            $table->text('comment')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();
            $table->unique(['deal_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_reviews');
    }
};
