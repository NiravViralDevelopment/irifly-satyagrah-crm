<?php

namespace Database\Seeders\Demo;

use App\Enums\LeadStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * A working to-do list: a few tasks late, several due today, the rest this
 * week, and some already done. Tied to real leads and units where it makes
 * sense, so a task opens onto something.
 */
final class DemoTaskSeeder
{
    /** title, priority, days from today (negative = late), hour or null, status, linked to (lead|unit|none), description */
    private const TASKS = [
        ['Send revised payment plan to the Kulkarni family', TaskPriority::High, -2, 12, TaskStatus::Todo, 'lead', 'They asked for a 20:80 plan instead of construction-linked.'],
        ['Collect KYC documents for the agreement', TaskPriority::Urgent, -1, null, TaskStatus::InProgress, 'lead', 'PAN, Aadhaar and two photographs from both buyers.'],
        ['Chase pending cheque clearance with the bank', TaskPriority::High, -1, 15, TaskStatus::Todo, 'none', null],
        ['Call back about the 3 BHK floor plan', TaskPriority::Medium, 0, 11, TaskStatus::Todo, 'lead', null],
        ['Prepare the sample flat for the Sunday visit', TaskPriority::High, 0, null, TaskStatus::InProgress, 'unit', 'Fresh flowers, lights on, AC switched on an hour before.'],
        ['Share brochure and price list on WhatsApp', TaskPriority::Low, 0, 17, TaskStatus::Todo, 'lead', null],
        ['Update unit availability on the property portals', TaskPriority::Medium, 0, null, TaskStatus::Todo, 'none', 'Three units were booked this week.'],
        ['Draft the agreement for sale', TaskPriority::High, 1, null, TaskStatus::Todo, 'unit', 'Legal team needs the final unit area and parking number.'],
        ['Arrange home loan meeting with the bank', TaskPriority::Medium, 2, 16, TaskStatus::Todo, 'lead', 'Buyer prefers SBI or HDFC.'],
        ['Weekly pipeline review with the team', TaskPriority::Medium, 3, 10, TaskStatus::Todo, 'none', null],
        ['Send possession timeline update to buyers', TaskPriority::Low, 5, null, TaskStatus::Todo, 'none', 'Lakeview Towers buyers, after the slab progress report.'],
        ['Confirm site visit transport for the weekend', TaskPriority::Medium, -4, 18, TaskStatus::Done, 'lead', null],
        ['Upload registration documents', TaskPriority::High, -6, null, TaskStatus::Done, 'unit', null],
        ['Follow up on the referral from an existing buyer', TaskPriority::Medium, -3, 12, TaskStatus::Done, 'lead', null],
    ];

    /**
     * @param  list<User>  $team
     */
    public function run(Company $company, User $owner, array $team): int
    {
        if (Task::query()->where('company_id', $company->id)->exists()) {
            return 0;
        }

        $tz = $company->timezone ?: 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->startOfDay();
        $people = $team === [] ? [$owner] : $team;

        $leads = Lead::query()->where('company_id', $company->id)
            ->whereNotIn('status', [LeadStatus::Converted, LeadStatus::Lost])
            ->orderByDesc('id')->limit(12)->get()->values();
        $units = Property::query()->where('company_id', $company->id)
            ->whereNotNull('project_id')->orderBy('id')->limit(6)->get()->values();

        $added = 0;

        foreach (self::TASKS as $i => [$title, $priority, $days, $hour, $status, $link, $description]) {
            $lead = $link === 'lead' ? $leads->get($i % max(1, $leads->count())) : null;
            $unit = $link === 'unit' ? $units->get($i % max(1, $units->count())) : null;
            $assignee = $lead->assigned_to ?? $people[$i % count($people)]->id;
            $day = $today->addDays($days);
            $due = $hour === null ? $day->endOfDay() : $day->setTime($hour, 0);

            $task = new Task;
            $task->forceFill([
                'company_id' => $company->id,
                'project_id' => $lead->project_id ?? $unit?->project_id,
                'title' => $title,
                'description' => $description,
                'priority' => $priority,
                'status' => $status,
                'due_at' => $due->utc(),
                'has_time' => $hour !== null,
                'lead_id' => $lead?->id,
                'property_id' => $unit?->id,
                'assigned_to' => $assignee,
                'created_by' => $owner->id,
                'completed_by' => $status === TaskStatus::Done ? $assignee : null,
                'completed_at' => $status === TaskStatus::Done ? $due->subHours(2)->utc() : null,
                'created_at' => $today->subDays(max(1, 7 - $days))->utc(),
            ])->save();

            $added++;
        }

        return $added;
    }
}
