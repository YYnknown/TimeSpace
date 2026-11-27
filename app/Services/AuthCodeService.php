<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthCodeService
{
    public const CODE_TTL_MINUTES = 10;

    public static function generateCode(int $length = 6): string
    {
        $max = (10 ** $length) - 1;
        $code = (string) random_int(0, $max);

        return str_pad($code, $length, '0', STR_PAD_LEFT);
    }

    public static function storeEmailVerificationCode(int $userId): string
    {
        $code = self::generateCode();

        DB::table('email_verification_codes')->updateOrInsert(
            ['user_id' => $userId],
            [
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
                'created_at' => now(),
            ]
        );

        return $code;
    }

    public static function verifyEmailVerificationCode(int $userId, string $code): bool
    {
        $record = DB::table('email_verification_codes')->where('user_id', $userId)->first();

        if (! $record) {
            return false;
        }

        if ($record->expires_at && now()->gt($record->expires_at)) {
            DB::table('email_verification_codes')->where('user_id', $userId)->delete();
            return false;
        }

        if (! Hash::check($code, $record->code_hash)) {
            return false;
        }

        DB::table('email_verification_codes')->where('user_id', $userId)->delete();

        return true;
    }

    public static function storePasswordResetCode(string $email): string
    {
        $code = self::generateCode();
        $email = mb_strtolower(trim($email));

        DB::table('password_reset_codes')->updateOrInsert(
            ['email' => $email],
            [
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
                'created_at' => now(),
            ]
        );

        return $code;
    }

    public static function verifyPasswordResetCode(string $email, string $code): bool
    {
        $email = mb_strtolower(trim($email));
        $record = DB::table('password_reset_codes')->where('email', $email)->first();

        if (! $record) {
            return false;
        }

        if ($record->expires_at && now()->gt($record->expires_at)) {
            DB::table('password_reset_codes')->where('email', $email)->delete();
            return false;
        }

        if (! Hash::check($code, $record->code_hash)) {
            return false;
        }

        DB::table('password_reset_codes')->where('email', $email)->delete();

        return true;
    }
}
