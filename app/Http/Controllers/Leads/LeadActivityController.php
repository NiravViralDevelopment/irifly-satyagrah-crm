<?php

namespace App\Http\Controllers\Leads;

use App\Enums\ActivityType;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Add a note or log a call on a lead's timeline. */
class LeadActivityController extends Controller
{
    public function __invoke(Request $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $data = $request->validate([
            'type' => ['required', Rule::in([ActivityType::Note->value, ActivityType::Call->value])],
            'body' => ['required', 'string', 'max:5000'],
        ], ['body.required' => 'Write what happened before saving.']);

        $type = ActivityType::from($data['type']);
        $lead->log($type, $request->user(), $data['body']);

        if ($type === ActivityType::Call) {
            $lead->forceFill(['last_contacted_at' => now()])->save();
        }

        $this->toast($type === ActivityType::Call ? 'Call logged.' : 'Note added.');

        return back();
    }
}
