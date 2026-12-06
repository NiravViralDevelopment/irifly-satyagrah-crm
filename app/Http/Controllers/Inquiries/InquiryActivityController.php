<?php

namespace App\Http\Controllers\Inquiries;

use App\Actions\Inquiries\ChangeInquiryStatus;
use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Add a note or log a call. A call to a new inquiry is its first reply. */
class InquiryActivityController extends Controller
{
    public function __invoke(Request $request, Inquiry $inquiry, ChangeInquiryStatus $change): RedirectResponse
    {
        Gate::authorize('update', $inquiry);

        $data = $request->validate([
            'type' => ['required', Rule::in([InquiryActivityType::Note->value, InquiryActivityType::Call->value])],
            'body' => ['required', 'string', 'max:5000'],
        ], ['body.required' => 'Write what happened before saving.']);

        $type = InquiryActivityType::from($data['type']);
        $inquiry->log($type, $request->user(), $data['body']);

        if ($type === InquiryActivityType::Call && $inquiry->status === InquiryStatus::New) {
            $change->handle($inquiry, InquiryStatus::InProgress, $request->user());
        }

        $this->toast($type === InquiryActivityType::Call ? 'Call logged.' : 'Note added.');

        return back();
    }
}
