<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\AssignLead;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LeadAssignmentController extends Controller
{
    public function __invoke(Request $request, Lead $lead, AssignLead $assign): RedirectResponse
    {
        Gate::authorize('update', $lead);
        Gate::authorize('manage', Lead::class);
        $user = $request->user();

        $data = $request->validate([
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
        ], ['assigned_to.exists' => 'Choose an active member of your team.']);

        $assignee = isset($data['assigned_to']) ? User::query()->teammatesOf($user)->findOrFail((int) $data['assigned_to']) : null;
        $assign->handle($lead, $assignee, $user);

        $this->toast($assignee ? "Assigned to {$assignee->name}." : 'Lead unassigned.');

        return back();
    }
}
