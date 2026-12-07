<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\AssignLead;
use App\Actions\Leads\ChangeLeadStatus;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Assign, change status or delete many leads at once. Managers and above only. */
class LeadBulkController extends Controller
{
    public function __invoke(Request $request, AssignLead $assign, ChangeLeadStatus $change): RedirectResponse
    {
        Gate::authorize('manage', Lead::class);
        $user = $request->user();

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['assign', 'status', 'delete'])],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
            'status' => ['required_if:action,status', 'nullable', Rule::enum(LeadStatus::class)],
            'lost_reason' => ['nullable', 'required_if:status,lost', 'string', 'max:255'],
        ], ['lost_reason.required_if' => 'Add a reason when marking leads as lost.']);

        // The company scope limits this to the user's own company.
        $leads = Lead::query()->visibleTo($user)->whereIn('id', $data['ids'])->get();

        DB::transaction(function () use ($leads, $data, $user, $assign, $change): void {
            $assignee = ($data['action'] === 'assign' && ! empty($data['assigned_to']))
                ? User::query()->teammatesOf($user)->findOrFail((int) $data['assigned_to'])
                : null;

            foreach ($leads as $lead) {
                match ($data['action']) {
                    'assign' => $assign->handle($lead, $assignee, $user),
                    'status' => $change->handle($lead, LeadStatus::from($data['status']), $user, $data['lost_reason'] ?? null),
                    'delete' => $lead->delete(),
                    default => null,
                };
            }
        });

        $n = $leads->count();
        $noun = $n === 1 ? 'lead' : 'leads';

        $this->toast(match ($data['action']) {
            'assign' => "{$n} {$noun} reassigned.",
            'status' => "{$n} {$noun} moved to ".LeadStatus::from($data['status'])->label().'.',
            'delete' => "{$n} {$noun} deleted.",
            default => "{$n} {$noun} updated.",
        });

        return back();
    }
}
