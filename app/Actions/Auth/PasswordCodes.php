<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Six-digit codes for resetting a forgotten password by email.
 *
 * A code lives for fifteen minutes, survives five wrong guesses, and is stored
 * hashed. Asking again replaces the old code, so only the newest one works.
 */
final class PasswordCodes
{
    /** How long a code stays usable. */
    public const MINUTES = 15;

    /** Wrong guesses allowed before the code is thrown away. */
    public const MAX_ATTEMPTS = 5;

    /** Codes are six digits, so "000123" must keep its leading zeros. */
    private const LENGTH = 6;

    /**
     * Sends a code to an active account. Says nothing about whether the
     * address belongs to one, so the page cannot be used to find accounts.
     */
    public function send(string $email): void
    {
        $user = User::query()->where('email', $email)->where('is_active', true)->first();

        if ($user === null) {
            return;
        }

        $code = str_pad((string) random_int(0, 999999), self::LENGTH, '0', STR_PAD_LEFT);

        DB::table('password_codes')->updateOrInsert(['email' => $email], [
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::MINUTES),
            'created_at' => now(),
        ]);

        $user->notify(new PasswordResetCode($code));
    }

    /**
     * Checks a code without using it up, for the step between the two forms.
     */
    public function check(string $email, string $code): bool
    {
        return $this->verify($email, $code) !== null;
    }

    /**
     * Sets the new password when the code is right, and returns the account.
     * The code is gone afterwards, whether it worked or not.
     */
    public function reset(string $email, string $code, string $password): ?User
    {
        $user = $this->verify($email, $code);

        if ($user === null) {
            return null;
        }

        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_codes')->where('email', $email)->delete();

        return $user;
    }

    /** The account this code belongs to, or null when it does not match. */
    private function verify(string $email, string $code): ?User
    {
        $row = DB::table('password_codes')->where('email', $email)->first();

        if ($row === null) {
            return null;
        }

        if (Carbon::parse($row->expires_at)->isPast() || $row->attempts >= self::MAX_ATTEMPTS) {
            DB::table('password_codes')->where('email', $email)->delete();

            return null;
        }

        if (! Hash::check($code, $row->code_hash)) {
            DB::table('password_codes')->where('email', $email)->increment('attempts');

            return null;
        }

        return User::query()->where('email', $email)->where('is_active', true)->first();
    }
}
