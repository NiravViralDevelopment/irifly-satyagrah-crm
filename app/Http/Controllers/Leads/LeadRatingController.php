<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\RateLead;
use App\Enums\LeadRating;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Mark a lead hot, warm or cold, or clear the rating. */
class LeadRatingController extends Controller
{
    public function __invoke(Request $request, Lead $lead, RateLead $rate): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $data = $request->validate(['rating' => ['nullable', Rule::enum(LeadRating::class)]]);
        $rating = isset($data['rating']) ? LeadRating::from($data['rating']) : null;

        $rate->handle($lead, $rating, $request->user());

        $this->toast($rating === null ? 'Rating cleared.' : "Marked {$rating->label()}.");

        return back();
    }
}
