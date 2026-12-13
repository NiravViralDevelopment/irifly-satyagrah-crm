<?php

namespace App\Http\Controllers\SiteVisits;

use App\Actions\SiteVisits\SiteVisitService;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\SiteVisit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The page a visitor opens from the link the salesperson sends after a site
 * visit. No sign-in: the long random token in the link is the key, it works
 * for 30 days, and it takes one answer.
 */
class VisitFeedbackController extends Controller
{
    public const VALID_DAYS = 30;

    public function show(string $token): Response
    {
        $visit = $this->visit($token);
        $company = Company::query()->find($visit->company_id);

        return Inertia::render('public/visit-feedback', [
            'token' => $token,
            'company' => ['name' => $company?->name, 'logo' => $company?->logoUrl()],
            'visit' => [
                'place' => $visit->place(),
                'on' => $visit->completed_at?->toIso8601String(),
                'name' => $visit->subject()?->name,
            ],
            'answered' => $visit->customer_feedback_at !== null,
        ]);
    }

    public function store(Request $request, string $token, SiteVisitService $visits): RedirectResponse
    {
        $visit = $this->visit($token);

        if ($visit->customer_feedback_at === null) {
            $data = $request->validate([
                'rating' => ['required', 'integer', 'between:1,5'],
                'comments' => ['nullable', 'string', 'max:2000'],
            ], ['rating.required' => 'Choose from 1 to 5 stars.']);

            $visits->recordFeedback($visit, (int) $data['rating'], $data['comments'] ?? null);
        }

        return back();
    }

    private function visit(string $token): SiteVisit
    {
        $visit = SiteVisit::query()->withoutGlobalScopes()
            ->with(['lead' => fn ($q) => $q->withoutGlobalScopes(), 'customer' => fn ($q) => $q->withoutGlobalScopes(), 'property' => fn ($q) => $q->withoutGlobalScopes(), 'project' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('feedback_token', $token)
            ->first();

        abort_if($visit === null || $visit->completed_at === null || $visit->completed_at->lt(now()->subDays(self::VALID_DAYS)), 404);

        return $visit;
    }
}
