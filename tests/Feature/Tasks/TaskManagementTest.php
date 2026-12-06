<?php

namespace Tests\Feature\Tasks;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Property;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DailyDigest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    private function task(array $overrides = []): Task
    {
        $task = new Task(['title' => 'Call the bank about the loan', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Todo]);
        $task->forceFill([
            'company_id' => $this->company->id,
            'assigned_to' => $this->agent->id,
            'created_by' => $this->owner->id,
            ...$overrides,
        ])->save();

        return $task;
    }

    private function today(): string
    {
        return now('Asia/Kolkata')->format('Y-m-d');
    }

    public function test_a_task_can_be_added_with_just_a_title(): void
    {
        $this->actingAs($this->agent)->post(route('tasks.store'), ['title' => '  Book the brochure printing  '])->assertSessionHasNoErrors();

        $task = Task::query()->firstOrFail();
        $this->assertSame('Book the brochure printing', $task->title);
        $this->assertSame($this->agent->id, $task->assigned_to);
        $this->assertSame(TaskPriority::Medium, $task->priority);
        $this->assertSame(TaskStatus::Todo, $task->status);
        $this->assertNull($task->due_at);

        $this->actingAs($this->agent)->post(route('tasks.store'), ['title' => ''])->assertSessionHasErrors('title');
    }

    public function test_a_manager_gives_a_task_with_a_deadline_about_a_lead(): void
    {
        $project = Project::factory()->forCompany($this->company)->create();
        $lead = Lead::factory()->forCompany($this->company)->create(['project_id' => $project->id]);

        $this->actingAs($this->owner)->post(route('tasks.store'), [
            'title' => 'Prepare the cost sheet',
            'description' => 'Include parking and club house',
            'priority' => 'urgent',
            'due_date' => $this->today(),
            'due_time' => '17:30',
            'assigned_to' => $this->agent->id,
            'related_type' => 'lead',
            'related_id' => $lead->id,
        ])->assertSessionHasNoErrors();

        $task = Task::query()->firstOrFail();
        $this->assertSame($this->agent->id, $task->assigned_to);
        $this->assertSame($lead->id, $task->lead_id);
        $this->assertSame($project->id, $task->project_id, 'A task about a lead joins its project.');
        $this->assertTrue($task->has_time);
        $this->assertSame('17:30', $task->due_at->setTimezone('Asia/Kolkata')->format('H:i'));

        $this->actingAs($this->owner)->get(route('leads.show', $lead))
            ->assertInertia(fn (Assert $page) => $page->has('tasks.items', 1)->where('tasks.items.0.title', 'Prepare the cost sheet'));
    }

    public function test_a_date_without_a_time_is_due_by_the_end_of_that_day(): void
    {
        $this->actingAs($this->owner)->post(route('tasks.store'), ['title' => 'Renew RERA', 'due_date' => '2027-01-15'])->assertSessionHasNoErrors();

        $task = Task::query()->firstOrFail();
        $this->assertFalse($task->has_time);
        $this->assertSame('2027-01-15 23:59', $task->due_at->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));

        $this->actingAs($this->owner)->post(route('tasks.store'), ['title' => 'No date', 'due_time' => '10:00'])->assertSessionHasErrors('due_date');
    }

    public function test_agents_keep_tasks_for_themselves_and_see_only_theirs(): void
    {
        $this->actingAs($this->agent)->post(route('tasks.store'), ['title' => 'Mine', 'assigned_to' => $this->owner->id])->assertSessionHasNoErrors();
        $this->assertSame($this->agent->id, Task::query()->where('title', 'Mine')->value('assigned_to'));

        $other = User::factory()->inCompany($this->company)->create();
        $theirs = $this->task(['title' => 'Theirs', 'assigned_to' => $other->id, 'created_by' => $other->id]);

        $this->actingAs($this->agent)->get(route('tasks.index'))
            ->assertInertia(fn (Assert $page) => $page->component('tasks/index')->has('tasks.data', 1)->where('tasks.data.0.title', 'Mine'));
        $this->actingAs($this->agent)->patch(route('tasks.status', $theirs), ['status' => 'done'])->assertForbidden();

        $this->actingAs($this->owner)->get(route('tasks.index'))->assertInertia(fn (Assert $page) => $page->has('tasks.data', 2));
    }

    public function test_ticking_a_task_done_and_reopening_it(): void
    {
        $task = $this->task();

        $this->actingAs($this->agent)->patch(route('tasks.status', $task), ['status' => 'done'])->assertSessionHasNoErrors();
        $task->refresh();
        $this->assertSame(TaskStatus::Done, $task->status);
        $this->assertSame($this->agent->id, $task->completed_by);
        $this->assertNotNull($task->completed_at);

        $this->actingAs($this->agent)->get(route('tasks.index', ['view' => 'done']))
            ->assertInertia(fn (Assert $page) => $page->has('tasks.data', 1)->where('counts.done', 1)->where('counts.open', 0));

        $this->actingAs($this->agent)->patch(route('tasks.status', $task), ['status' => 'todo'])->assertSessionHasNoErrors();
        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_editing_a_task(): void
    {
        $task = $this->task();

        $this->actingAs($this->owner)->patch(route('tasks.update', $task), [
            'title' => 'Call the bank and the builder',
            'priority' => 'high',
            'due_date' => '2027-02-01',
            'status' => 'in_progress',
            'assigned_to' => $this->owner->id,
        ])->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('Call the bank and the builder', $task->title);
        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertSame(TaskStatus::InProgress, $task->status);
        $this->assertSame($this->owner->id, $task->assigned_to);
    }

    public function test_only_the_person_who_set_a_task_or_a_manager_deletes_it(): void
    {
        $task = $this->task();

        $this->actingAs($this->agent)->delete(route('tasks.destroy', $task))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('tasks.destroy', $task))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($task);
    }

    public function test_another_groups_tasks_and_records_are_out_of_reach(): void
    {
        $otherGroup = Company::factory()->create();
        $foreign = new Task(['title' => 'Elsewhere', 'priority' => TaskPriority::Low, 'status' => TaskStatus::Todo]);
        $foreign->forceFill(['company_id' => $otherGroup->id])->save();
        $foreignListing = Property::factory()->forCompany($otherGroup)->create();

        $this->actingAs($this->owner)->patch(route('tasks.status', $foreign), ['status' => 'done'])->assertNotFound();
        $this->actingAs($this->owner)->post(route('tasks.store'), [
            'title' => 'Sneaky',
            'related_type' => 'property',
            'related_id' => $foreignListing->id,
        ])->assertSessionHasErrors('related_id');
        $this->assertSame(0, Task::query()->where('title', 'Sneaky')->count());
    }

    public function test_counts_and_the_menu_badge_show_whats_due(): void
    {
        $this->task(['due_at' => now()->subDay()]);
        $this->task(['due_at' => now('Asia/Kolkata')->endOfDay()->subMinute()->utc()]);
        $this->task(['due_at' => now()->addDays(5)]);
        $this->task(['due_at' => null]);

        $this->actingAs($this->agent)->get(route('tasks.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.open', 4)
                ->where('counts.overdue', 1)
                ->where('counts.today', 1)
                ->where('tasksDue', 2)
                ->where('tasks.data.0.overdue', true)
                ->where('tasks.data.3.dueAt', null));
    }

    public function test_the_morning_email_lists_tasks_due(): void
    {
        Notification::fake();
        $this->task(['due_at' => now()->subDay(), 'title' => 'Overdue thing']);
        $this->task(['due_at' => now()->addDays(3)]);

        $this->artisan('irifly:daily-digest')->assertSuccessful();

        Notification::assertSentTo($this->agent, DailyDigest::class, fn (DailyDigest $n) => $n->tasks->count() === 1 && $n->followUps->isEmpty());
    }

    public function test_tasks_are_closed_when_the_plan_does_not_include_them(): void
    {
        $this->company->forceFill(['module_overrides' => ['tasks' => false]])->save();
        $this->owner->refresh();

        $this->actingAs($this->owner)->get(route('tasks.index'))
            ->assertInertia(fn (Assert $page) => $page->component('module-locked'));
    }
}
