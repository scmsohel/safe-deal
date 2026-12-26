<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Own lines of the news bar at the top of the site (Bangla and English text, optional end date).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticker_items', function (Blueprint $table) {
            $table->id();
            $table->string('text_bn', 200)->nullable();
            $table->string('text_en', 200)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticker_items');
    }
};
