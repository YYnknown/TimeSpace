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
        Schema::create('mystery_shopper_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id')->constrained('mystery_shopper_tasks')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->unsignedTinyInteger('booking_score');
            $table->unsignedTinyInteger('cleanliness_score');
            $table->unsignedTinyInteger('staff_score');
            $table->unsignedTinyInteger('room_match_score');
            $table->unsignedTinyInteger('menu_score')->nullable();
            $table->text('comment')->nullable();

            $table->unique('task_id');
            $table->unique('order_id');
            $table->index(['user_id', 'created_at']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mystery_shopper_reports');
    }
};
