<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Actions\Platform\StartTrialGroup;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every signed-in user works inside a company. Accounts created before
 * companies existed get one, with the user as its owner.
 * Accounts their company has turned off are signed out.
 */
class EnsureUserHasCompany
{
    public const TURNED_OFF = 'Your account has been turned off. Ask the owner or an admin of your group to turn it back on.';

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

        // Platform admins have their own area and belong to no group.
        if ($user !== null && $user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user !== null && $user->company_id === null) {
            DB::transaction(function () use ($user): void {
                $company = app(StartTrialGroup::class)->handle($user->name."'s group", $user->email);
                $user->forceFill(['company_id' => $company->id, 'role' => UserRole::Owner])->save();
            });
        }

        return $next($request);
    }
}
