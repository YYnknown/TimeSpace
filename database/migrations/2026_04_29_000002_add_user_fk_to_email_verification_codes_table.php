<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // email_verification_codes.user_id is the primary key; if any orphaned rows exist,
        // delete them before adding the foreign key.
        DB::table('email_verification_codes')
            ->whereNotExists(function ($query) {
                $query
                    ->select(DB::raw(1))
                    ->from('users')
                    ->whereColumn('users.id', 'email_verification_codes.user_id');
            })
            ->delete();

        Schema::table('email_verification_codes', function (Blueprint $table) {
            $table
                ->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('email_verification_codes', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
    }
};

