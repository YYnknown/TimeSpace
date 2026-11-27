<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('board_games', function (Blueprint $table) {
            $table->string('platform')->default('board')->after('description');
            $table->string('game_type')->default('')->after('platform');
            $table->string('players')->default('')->after('game_type');
        });
    }

    public function down(): void
    {
        Schema::table('board_games', function (Blueprint $table) {
            $table->dropColumn(['platform', 'game_type', 'players']);
        });
    }
};

