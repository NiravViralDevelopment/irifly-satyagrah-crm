<?php

namespace App\Http\Controllers\Inquiries;

use App\Actions\Inquiries\SaveInquiryAsRequirement;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Keep the inquiry's wish on the customer's profile. */
class InquiryRequirementController extends Controller
{
    public function __invoke(Request $request, Inquiry $inquiry, SaveInquiryAsRequirement $save): RedirectResponse
    {
        Gate::authorize('update', $inquiry);
        $customer = $inquiry->customer_id ? Customer::query()->find($inquiry->customer_id) : null;
        abort_if($customer === null || $inquiry->intent === null, 422, 'This inquiry has no customer or no requirement to save.');
        Gate::authorize('update', $customer);

        $save->handle($inquiry, $request->user());

        $this->toast("Saved to {$customer->name}'s requirements.");

        return back();
    }
}
