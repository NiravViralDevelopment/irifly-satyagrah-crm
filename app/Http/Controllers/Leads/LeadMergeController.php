<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\MergeLeads;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Managers: fold a duplicate lead into this one. */
class LeadMergeController extends Controller
{
    public function __invoke(Request $request, Lead $lead, MergeLeads $merge): RedirectResponse
    {
        Gate::authorize('manage', Lead::class);
        Gate::authorize('update', $lead);

        $data = $request->validate([
            'duplicate_id' => ['required', 'integer', Rule::notIn([$lead->id])],
        ], ['duplicate_id.not_in' => 'Choose a different lead to merge.']);

        $duplicate = Lead::query()->findOrFail((int) $data['duplicate_id']);
        Gate::authorize('update', $duplicate);

        $merge->handle($lead, $duplicate, $request->user());

        $this->toast("{$duplicate->name} merged into {$lead->name}.");

        return to_route('leads.show', $lead);
    }
}
