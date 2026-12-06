<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\ChangeLeadStatus;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LeadStatusController extends Controller
{
    public function __invoke(Request $request, Lead $lead, ChangeLeadStatus $change): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $data = $request->validate([
            'status' => ['required', Rule::enum(LeadStatus::class)],
            'lost_reason' => ['nullable', 'required_if:status,lost', 'string', 'max:255'],
        ], [
            'lost_reason.required_if' => 'Add a reason when marking a lead as lost.',
        ]);

        $status = LeadStatus::from($data['status']);
        $change->handle($lead, $status, $request->user(), $data['lost_reason'] ?? null);

        $this->toast($status === LeadStatus::Converted
            ? "Moved to Converted. {$lead->name} is now in Customers."
            : "Moved to {$status->label()}.");

        return back();
    }
}
