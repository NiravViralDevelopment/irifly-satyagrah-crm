<?php

namespace App\Http\Controllers\Inquiries;

use App\Actions\Inquiries\ChangeInquiryStatus;
use App\Actions\Inquiries\SaveInquiry;
use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Assign, change status or delete many inquiries at once. Managers and above only. */
class InquiryBulkController extends Controller
{
    public function __invoke(Request $request, ChangeInquiryStatus $change, SaveInquiry $save): RedirectResponse
    {
        Gate::authorize('manage', Inquiry::class);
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
            'status' => ['required_if:action,status', 'nullable', Rule::enum(InquiryStatus::class)],
        ]);

        // The company scope limits this to the user's own company.
        $inquiries = Inquiry::query()->visibleTo($user)->whereIn('id', $data['ids'])->get();

        DB::transaction(function () use ($inquiries, $data, $user, $change, $save): void {
            foreach ($inquiries as $inquiry) {
                match ($data['action']) {
                    'assign' => $save->update($inquiry, ['assigned_to' => $data['assigned_to'] ?? null], $user),
                    'status' => $change->handle($inquiry, InquiryStatus::from($data['status']), $user),
                    'delete' => $inquiry->delete(),
                    default => null,
                };
            }
        });

        $n = $inquiries->count();
        $noun = $n === 1 ? 'inquiry' : 'inquiries';

        $this->toast(match ($data['action']) {
            'assign' => "{$n} {$noun} reassigned.",
            'status' => "{$n} {$noun} marked as ".mb_strtolower(InquiryStatus::from($data['status'])->label()).'.',
            'delete' => "{$n} {$noun} deleted.",
            default => "{$n} {$noun} updated.",
        });

        return back();
    }
}
