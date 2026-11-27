<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->enum('booking_mode', ['room', 'table'])
                ->default('room')
                ->after('price_per_minute');
            $table->unsignedInteger('tables_count')
                ->default(0)
                ->after('booking_mode');
            $table->unsignedInteger('max_people')
                ->default(1)
                ->after('tables_count');
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['booking_mode', 'tables_count', 'max_people']);
        });
    }
};

