<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('room_review_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('room_reviews')->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();

            $table->index(['review_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_review_photos');
    }
};
