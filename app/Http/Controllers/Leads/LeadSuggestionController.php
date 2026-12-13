<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\LeadPriorities;
use App\Ai\NextStepAdvisor;
use App\Enums\FollowUpStatus;
use App\Enums\SiteVisitStatus;
use App\Http\Controllers\Controller;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\SiteVisit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * "Suggest next step" on a lead's page. With an Anthropic key on the server,
 * Claude reads the lead's history and suggests a step and a message to send;
 * without one, or when Claude cannot answer, the CRM's own rules do.
 */
class LeadSuggestionController extends Controller
{
    public function __invoke(Lead $lead, NextStepAdvisor $advisor): JsonResponse
    {
        Gate::authorize('update', $lead);

        if ($advisor->isConfigured()) {
            try {
                $s = $advisor->suggest($lead);

                return response()->json(['source' => 'ai', 'step' => $s->step, 'why' => $s->why, 'message' => $s->message, 'notice' => null]);
            } catch (RuntimeException $e) {
                Log::warning('Next-step suggestion failed.', ['lead' => $lead->id, 'error' => $e->getMessage()]);
                $notice = $e->getMessage().' This suggestion is from the CRM\'s own rules.';
            }
        }

        return response()->json(['source' => 'rules', ...$this->fromRules($lead), 'message' => null, 'notice' => $notice ?? null]);
    }

    /** @return array{step: string, why: string} */
    private function fromRules(Lead $lead): array
    {
        $visited = SiteVisit::query()->where('lead_id', $lead->id)->where('status', SiteVisitStatus::Done->value)->exists();
        $next = FollowUp::query()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending->value)->orderBy('due_at')->first();
        $found = LeadPriorities::assess($lead, $visited, $next !== null, now());

        if ($found !== null) {
            return ['step' => $found['step'], 'why' => $found['reason']];
        }

        if ($next !== null) {
            return ['step' => 'Nothing urgent. Keep to the follow-up already planned.', 'why' => "{$next->type->label()} planned for {$next->due_at->setTimezone($lead->company->timezone ?? 'Asia/Kolkata')->format('j M, g:i a')}."];
        }

        return ['step' => 'Plan the next follow-up so the lead does not go quiet.', 'why' => 'Nothing is planned for this lead yet.'];
    }
}
