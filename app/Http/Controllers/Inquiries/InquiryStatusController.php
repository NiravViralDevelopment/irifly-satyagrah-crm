<?php

namespace App\Http\Controllers\Inquiries;

use App\Actions\Inquiries\ChangeInquiryStatus;
use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class InquiryStatusController extends Controller
{
    public function __invoke(Request $request, Inquiry $inquiry, ChangeInquiryStatus $change): RedirectResponse
    {
        Gate::authorize('update', $inquiry);

        $data = $request->validate([
            'status' => ['required', Rule::enum(InquiryStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = InquiryStatus::from($data['status']);
        $change->handle($inquiry, $status, $request->user(), $data['note'] ?? null);

        $this->toast("Marked as {$status->label()}.");

        return back();
    }
}
