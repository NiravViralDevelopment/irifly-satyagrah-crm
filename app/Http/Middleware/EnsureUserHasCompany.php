<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every signed-in user works inside a company. Accounts created before
 * companies existed get one, with the user as its owner.
 * Accounts their company has turned off are signed out.
 */
class EnsureUserHasCompany
{
    public const TURNED_OFF = 'Your account has been turned off. Ask your company owner or admin to turn it back on.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->is_active === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => self::TURNED_OFF,
            ]);
        }

        if ($user !== null && $user->company_id === null) {
            DB::transaction(function () use ($user): void {
                $company = Company::create([
                    'name' => $user->name."'s company",
                    'slug' => Str::slug($user->name).'-'.Str::lower(Str::random(6)),
                    'email' => $user->email,
                    'trial_ends_at' => now()->addDays(14),
                ]);

                $user->forceFill(['company_id' => $company->id, 'role' => UserRole::Owner])->save();
            });
        }

        return $next($request);
    }
}
