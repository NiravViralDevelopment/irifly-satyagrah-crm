<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * The company whose data the current request may touch.
 *
 * Web requests take it from the signed-in user. A signed-in user without a
 * company gets 0, which matches no rows: the scope fails closed. Console
 * commands and seeders have no user and see every company, so code that
 * runs there must filter by company itself.
 */
final class CurrentCompany
{
    public static function id(): ?int
    {
        if (! Auth::check()) {
            return null;
        }

        // Platform admins work across every group; their screens filter by group explicitly.
        if (Auth::user()->is_super_admin) {
            return null;
        }

        return (int) (Auth::user()->company_id ?? 0);
    }

    public static function timezone(): string
    {
        return Auth::user()?->company?->timezone ?? 'Asia/Kolkata';
    }
}
