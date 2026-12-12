<?php

namespace App\Http\Presenters;

use App\Enums\ExpenseCategory;
use App\Enums\ExpenseStatus;
use App\Enums\PaymentMode;
use App\Models\Expense;
use App\Models\User;
use App\Support\ProjectNames;

/** Business expenses as the pages need them. Amounts in paise. */
final class ExpensePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Expense $e, User $viewer): array
    {
        return [
            'id' => $e->id,
            'reference' => $e->reference,
            'spentOn' => $e->spent_on->toDateString(),
            'category' => ['value' => $e->category->value, 'label' => $e->category->label()],
            'title' => $e->title,
            'paidTo' => $e->paid_to,
            'amount' => $e->amount,
            'paidMode' => $e->paid_mode ? ['value' => $e->paid_mode->value, 'label' => $e->paid_mode->label()] : null,
            'billNumber' => $e->bill_number,
            'notes' => $e->notes,
            'status' => ['value' => $e->status->value, 'label' => $e->status->label(), 'tone' => $e->status->tone()],
            'reviewNote' => $e->review_note,
            'reviewedBy' => $e->reviewer?->name,
            'reviewedAt' => $e->reviewed_at?->toIso8601String(),
            'receipt' => $e->receipt_path !== null ? ['name' => $e->receipt_name] : null,
            'project' => ProjectNames::ref($e->project_id),
            'createdBy' => $e->creator ? ['id' => $e->creator->id, 'name' => $e->creator->name] : null,
            'can' => [
                'update' => $viewer->can('update', $e),
                'review' => $viewer->can('review', $e),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'categories' => ExpenseCategory::options(),
            'statuses' => array_map(
                fn (ExpenseStatus $s): array => ['value' => $s->value, 'label' => $s->label(), 'tone' => $s->tone()],
                ExpenseStatus::cases(),
            ),
            'modes' => PaymentMode::options(),
        ];
    }
}
