<?php

namespace App\Http\Controllers\Leads;

use App\Enums\ActivityType;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\PriceList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Notes on the lead's timeline that a price list went to them on WhatsApp.
 * The message itself leaves from the salesperson's own phone.
 */
class LeadShareController extends Controller
{
    public function __invoke(Request $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);
        $data = $request->validate(['price_list_id' => ['required', 'integer']]);

        $list = PriceList::query()->withinProjectsOf($request->user())->where('is_active', true)->findOrFail((int) $data['price_list_id']);
        $lead->log(ActivityType::Shared, $request->user(), null, ['what' => 'price_list', 'id' => $list->id, 'title' => $list->title]);
        $lead->forceFill(['last_contacted_at' => now()])->saveQuietly();

        return back();
    }
}
