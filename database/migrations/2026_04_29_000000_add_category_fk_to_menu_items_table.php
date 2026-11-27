<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // If there are existing rows with a category_id that doesn't exist in categories,
        // null them out before adding the foreign key to avoid migration failure.
        DB::table('menu_items')
            ->whereNotNull('category_id')
            ->whereNotExists(function ($query) {
                $query
                    ->select(DB::raw(1))
                    ->from('categories')
                    ->whereColumn('categories.id', 'menu_items.category_id');
            })
            ->update(['category_id' => null]);

        Schema::table('menu_items', function (Blueprint $table) {
            $table->index('category_id');
            $table
                ->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropIndex(['category_id']);
        });
    }
};

