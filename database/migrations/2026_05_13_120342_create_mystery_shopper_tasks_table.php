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
        Schema::create('mystery_shopper_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Rooms use custom PK room_id
            $table->unsignedBigInteger('room_id')->nullable();

            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();

            $table->string('title');
            $table->text('description')->nullable();

            $table->enum('status', ['pending', 'booked', 'completed', 'cancelled'])->default('pending');

            // One order should not be linked to multiple tasks
            $table->unique('order_id');

            $table->index(['user_id', 'status']);
            $table->timestamps();

            $table->foreign('room_id')->references('room_id')->on('rooms')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mystery_shopper_tasks');
    }
};
