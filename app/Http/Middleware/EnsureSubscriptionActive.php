<?php

namespace App\Http\Middleware;

use App\Enums\SubscriptionPhase;
use App\Support\Platform;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the CRM when a group's subscription has run out (after the grace days)
 * or the super admin suspended or cancelled it. Owners and admins of an expired
 * group are sent to Subscription to renew; nothing is deleted.
 */
class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $company = $user?->company;

        if ($company === null) {
            return $next($request);
        }

        $subscription = $company->subscription();

        if ($subscription->allowsAccess()) {
            return $next($request);
        }

        if ($subscription->phase === SubscriptionPhase::Expired && $user->canManageTeam()) {
            return redirect()->route('subscription.index');
        }

        return Inertia::render('account-paused', [
            'phase' => $subscription->toArray(),
            'reason' => $company->status_reason,
            'canRenew' => $subscription->phase === SubscriptionPhase::Expired && $user->canManageTeam(),
            'support' => ['email' => Platform::get('support_email'), 'phone' => Platform::get('support_phone')],
        ])->toResponse($request);
    }
}
