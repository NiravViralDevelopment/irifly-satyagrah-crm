<?php

namespace App\Http\Presenters;

use App\Enums\InspectionResult;
use App\Enums\MilestoneStatus;
use App\Enums\PartyKind;
use App\Enums\PaymentMode;
use App\Enums\SiteExpenseCategory;
use App\Models\ConstructionMilestone;
use App\Models\ConstructionParty;
use App\Models\LabourEntry;
use App\Models\MilestoneUpdate;
use App\Models\QualityInspection;
use App\Models\SiteExpense;
use App\Support\ProjectNames;

/**
 * Shapes construction records for the React pages (resources/js/types/crm.ts).
 */
final class ConstructionPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function milestone(ConstructionMilestone $m, string $today): array
    {
        return [
            'id' => $m->id,
            'name' => $m->name,
            'description' => $m->description,
            'status' => ['value' => $m->status->value, 'label' => $m->status->label(), 'tone' => $m->status->tone()],
            'progress' => $m->progress,
            'weight' => $m->weight,
            'project' => ProjectNames::ref($m->project_id),
            'plannedStart' => $m->planned_start?->toDateString(),
            'plannedEnd' => $m->planned_end?->toDateString(),
            'actualStart' => $m->actual_start?->toDateString(),
            'actualEnd' => $m->actual_end?->toDateString(),
            'isLate' => $m->isLate($today),
            'contractor' => $m->relationLoaded('contractor') && $m->contractor
                ? ['id' => $m->contractor->id, 'name' => $m->contractor->name]
                : null,
            'position' => $m->position,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function update(MilestoneUpdate $u): array
    {
        return [
            'id' => $u->id,
            'reportedOn' => $u->reported_on->toDateString(),
            'progress' => $u->progress,
            'note' => $u->note,
            'by' => $u->relationLoaded('creator') ? $u->creator?->name : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function party(ConstructionParty $p): array
    {
        return [
            'id' => $p->id,
            'kind' => ['value' => $p->kind->value, 'label' => $p->kind->label()],
            'name' => $p->name,
            'trade' => $p->trade,
            'contactPerson' => $p->contact_person,
            'mobile' => $p->mobile,
            'email' => $p->email,
            'gstin' => $p->gstin,
            'city' => $p->city,
            'address' => $p->address,
            'notes' => $p->notes,
            'isActive' => $p->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function inspection(QualityInspection $i): array
    {
        return [
            'id' => $i->id,
            'title' => $i->title,
            'project' => ProjectNames::ref($i->project_id),
            'milestone' => $i->relationLoaded('milestone') && $i->milestone
                ? ['id' => $i->milestone->id, 'name' => $i->milestone->name]
                : null,
            'inspectedOn' => $i->inspected_on->toDateString(),
            'result' => ['value' => $i->result->value, 'label' => $i->result->label(), 'tone' => $i->result->tone()],
            'inspector' => $i->inspector,
            'findings' => $i->findings,
            'recheckOn' => $i->recheck_on?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function labour(LabourEntry $l): array
    {
        return [
            'id' => $l->id,
            'project' => ProjectNames::ref($l->project_id),
            'workedOn' => $l->worked_on->toDateString(),
            'skilled' => $l->skilled,
            'unskilled' => $l->unskilled,
            'skilledRate' => $l->skilled_rate,
            'unskilledRate' => $l->unskilled_rate,
            'amount' => $l->amount,
            'notes' => $l->notes,
            'contractor' => $l->relationLoaded('contractor') && $l->contractor
                ? ['id' => $l->contractor->id, 'name' => $l->contractor->name]
                : null,
            'milestone' => $l->relationLoaded('milestone') && $l->milestone
                ? ['id' => $l->milestone->id, 'name' => $l->milestone->name]
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function expense(SiteExpense $e): array
    {
        return [
            'id' => $e->id,
            'reference' => $e->reference,
            'title' => $e->title,
            'category' => ['value' => $e->category->value, 'label' => $e->category->label()],
            'amount' => $e->amount,
            'spentOn' => $e->spent_on->toDateString(),
            'paidMode' => $e->paid_mode ? ['value' => $e->paid_mode->value, 'label' => $e->paid_mode->label()] : null,
            'billNumber' => $e->bill_number,
            'notes' => $e->notes,
            'project' => ProjectNames::ref($e->project_id),
            'party' => $e->relationLoaded('party') && $e->party
                ? ['id' => $e->party->id, 'name' => $e->party->name]
                : null,
            'milestone' => $e->relationLoaded('milestone') && $e->milestone
                ? ['id' => $e->milestone->id, 'name' => $e->milestone->name]
                : null,
        ];
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    public static function options(): array
    {
        return [
            'milestoneStatuses' => MilestoneStatus::options(),
            'partyKinds' => PartyKind::options(),
            'results' => InspectionResult::options(),
            'categories' => SiteExpenseCategory::options(),
            'modes' => PaymentMode::options(),
        ];
    }
}
