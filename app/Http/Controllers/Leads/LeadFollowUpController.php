<?php

namespace App\Http\Controllers\Leads;

use App\Actions\FollowUps\FollowUpService;
use App\Enums\ActivityType;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Support\CurrentCompany;
use App\Support\IndianInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Schedule the next follow-up, or mark the current one done (optionally scheduling the next).
 */
class LeadFollowUpController extends Controller
{
    public function __invoke(Request $request, Lead $lead, FollowUpService $followUps): RedirectResponse
    {
        Gate::authorize('update', $lead);

        if ($request->filled('next_follow_up_at')) {
            $request->merge([
                'next_follow_up_at' => IndianInput::localDateTime((string) $request->input('next_follow_up_at'), CurrentCompany::timezone()),
            ]);
        }

        $data = $request->validate([
            'action' => ['required', Rule::in(['schedule', 'done', 'clear'])],
            'next_follow_up_at' => ['nullable', 'required_if:action,schedule', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], ['next_follow_up_at.required_if' => 'Choose a date and time for the follow-up.']);

        $user = $request->user();
        $next = isset($data['next_follow_up_at']) ? Carbon::parse($data['next_follow_up_at']) : null;

        if ($data['action'] === 'done') {
            $lead->log(ActivityType::FollowUpDone, $user, $data['note'] ?? null);
            $lead->last_contacted_at = now();
            $lead->save();
            $followUps->completeLeadCurrent($lead, $user, $data['note'] ?? null);

            if ($next !== null) {
                $followUps->schedule($lead, $next, $user, log: false);
            }
        } else {
            // Follow-up records are the source of truth; the lead keeps its earliest pending one.
            $followUps->setLeadNext($lead, $data['action'] === 'clear' ? null : $next, $user);
        }

        $lead->refresh();

        if ($next !== null) {
            $lead->log(ActivityType::FollowUpScheduled, $user, $data['action'] === 'schedule' ? ($data['note'] ?? null) : null, ['at' => $next->toIso8601String()]);
        }

        $this->toast(match ($data['action']) {
            'done' => $next ? 'Follow-up done. Next one scheduled.' : 'Follow-up done.',
            'clear' => 'Follow-up removed.',
            default => 'Follow-up scheduled.',
        });

        return back();
    }
}
