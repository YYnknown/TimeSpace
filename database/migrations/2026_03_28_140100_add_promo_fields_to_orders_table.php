<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('promo_code_id')->nullable();
            $table->string('promo_code')->nullable();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);

            $table->foreign('promo_code_id')
                ->references('id')
                ->on('promo_codes')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['promo_code_id']);
            $table->dropColumn(['promo_code_id', 'promo_code', 'discount_percent', 'discount_amount']);
        });
    }
};
