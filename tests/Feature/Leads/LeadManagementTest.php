<?php

namespace Tests\Feature\Leads;

use App\Enums\ActivityType;
use App\Enums\GroupStatus;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeadManagementTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    private function validLead(array $overrides = []): array
    {
        return [
            'name' => 'Rohan Mehta',
            'mobile' => '+91 98200 41123',
            'email' => 'Rohan@Example.com',
            'interested_property' => '3 BHK, Skyline Heights',
            'budget_from' => '1,20,00,000',
            'budget_to' => '1,50,00,000',
            'preferred_location' => 'Andheri West',
            'property_category' => 'residential',
            'source' => 'website',
            'assigned_to' => (string) $this->agent->id,
            'next_follow_up_at' => '2030-01-10T11:00',
            'notes' => 'Wants an east-facing flat.',
            ...$overrides,
        ];
    }

    public function test_guests_cannot_see_leads(): void
    {
        $this->get(route('leads.index'))->assertRedirect(route('login'));
    }

    public function test_the_list_shows_only_the_companys_own_leads(): void
    {
        Lead::factory()->count(2)->forCompany($this->company)->create();
        Lead::factory()->count(3)->create(); // other companies

        $this->actingAs($this->owner)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('leads/index')
                ->has('leads.data', 2)
                ->where('leads.meta.total', 2));
    }

    public function test_another_companys_lead_cannot_be_opened_changed_or_deleted(): void
    {
        $foreign = Lead::factory()->create();

        $this->actingAs($this->owner)->get(route('leads.show', $foreign))->assertNotFound();
        $this->actingAs($this->owner)->patch(route('leads.status', $foreign), ['status' => 'contacted'])->assertNotFound();
        $this->actingAs($this->owner)->delete(route('leads.destroy', $foreign))->assertNotFound();
        $this->assertNotSoftDeleted($foreign);
    }

    public function test_bulk_actions_ignore_other_companies_leads(): void
    {
        $foreign = Lead::factory()->create();

        $this->actingAs($this->owner)
            ->post(route('leads.bulk'), ['ids' => [$foreign->id], 'action' => 'delete'])
            ->assertRedirect();

        $this->assertNotSoftDeleted($foreign);
    }

    public function test_agents_see_only_leads_assigned_to_them_or_created_by_them(): void
    {
        $mine = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $created = Lead::factory()->forCompany($this->company)->create(['created_by' => $this->agent->id]);
        $others = Lead::factory()->forCompany($this->company)->create();

        $this->actingAs($this->agent)
            ->get(route('leads.index'))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 2));

        $this->actingAs($this->agent)->get(route('leads.show', $mine))->assertOk();
        $this->actingAs($this->agent)->get(route('leads.show', $created))->assertOk();
        $this->actingAs($this->agent)->get(route('leads.show', $others))->assertForbidden();
    }

    public function test_a_lead_is_created_with_normalised_values_and_a_timeline_entry(): void
    {
        $this->actingAs($this->owner)
            ->post(route('leads.store'), $this->validLead())
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $lead = Lead::query()->sole();
        $this->assertSame($this->company->id, $lead->company_id);
        $this->assertSame('+919820041123', $lead->mobile);
        $this->assertSame('rohan@example.com', $lead->email);
        $this->assertSame(1_20_00_000 * 100, $lead->budget_from);
        $this->assertSame(1_50_00_000 * 100, $lead->budget_to);
        $this->assertSame(LeadStatus::New, $lead->status);
        $this->assertSame($this->agent->id, $lead->assigned_to);
        $this->assertSame($this->owner->id, $lead->created_by);
        // 11:00 in India is 05:30 UTC
        $this->assertSame('2030-01-10 05:30', $lead->next_follow_up_at->utc()->format('Y-m-d H:i'));
        $this->assertTrue($lead->activities()->where('type', ActivityType::Created)->exists());
    }

    public function test_required_fields_and_formats_are_validated(): void
    {
        $this->actingAs($this->owner)
            ->post(route('leads.store'), $this->validLead([
                'name' => '',
                'mobile' => '12345',
                'email' => 'not-an-email',
                'budget_from' => '50,00,000',
                'budget_to' => '40,00,000',
                'source' => 'carrier-pigeon',
            ]))
            ->assertSessionHasErrors(['name', 'mobile', 'email', 'budget_to', 'source']);

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_the_same_mobile_cannot_be_added_twice_in_a_company_but_can_in_another(): void
    {
        Lead::factory()->forCompany($this->company)->create(['mobile' => '+919820041123']);
        Lead::factory()->create(['mobile' => '+919999911111']); // another company

        $this->actingAs($this->owner)
            ->post(route('leads.store'), $this->validLead(['mobile' => '09820041123']))
            ->assertSessionHasErrors(['mobile' => 'A lead with this mobile number already exists.']);

        $this->actingAs($this->owner)
            ->post(route('leads.store'), $this->validLead(['mobile' => '9999911111']))
            ->assertSessionHasNoErrors();
    }

    public function test_an_agent_cannot_assign_a_lead_to_someone_else(): void
    {
        $this->actingAs($this->agent)
            ->post(route('leads.store'), $this->validLead(['assigned_to' => (string) $this->owner->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($this->agent->id, Lead::query()->sole()->assigned_to);
    }

    public function test_leads_cannot_be_assigned_to_people_in_another_company(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create();
        $outsider = User::factory()->inCompany(Company::factory()->create(), UserRole::Agent)->create();

        $this->actingAs($this->owner)
            ->patch(route('leads.assign', $lead), ['assigned_to' => $outsider->id])
            ->assertSessionHasErrors('assigned_to');

        $this->assertNull($lead->fresh()->assigned_to);
    }

    public function test_changing_status_is_recorded_and_lost_needs_a_reason(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create();

        $this->actingAs($this->owner)
            ->patch(route('leads.status', $lead), ['status' => 'lost'])
            ->assertSessionHasErrors('lost_reason');

        $this->actingAs($this->owner)
            ->patch(route('leads.status', $lead), ['status' => 'lost', 'lost_reason' => 'Budget too low'])
            ->assertSessionHasNoErrors();

        $lead->refresh();
        $this->assertSame(LeadStatus::Lost, $lead->status);
        $this->assertSame('Budget too low', $lead->lost_reason);
        $this->assertTrue($lead->activities()->where('type', ActivityType::StatusChanged)->exists());

        $this->actingAs($this->owner)->patch(route('leads.status', $lead), ['status' => 'converted']);
        $lead->refresh();
        $this->assertNotNull($lead->converted_at);
        $this->assertNull($lead->lost_reason);
    }

    public function test_follow_ups_can_be_scheduled_completed_and_cleared(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create();

        $this->actingAs($this->owner)
            ->patch(route('leads.followup', $lead), ['action' => 'schedule', 'next_follow_up_at' => '2030-02-01T10:30'])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($lead->fresh()->next_follow_up_at);

        $this->actingAs($this->owner)
            ->patch(route('leads.followup', $lead), ['action' => 'done', 'note' => 'Called, will visit Sunday'])
            ->assertSessionHasNoErrors();
        $this->assertNull($lead->fresh()->next_follow_up_at);
        $this->assertNotNull($lead->fresh()->last_contacted_at);
        $this->assertTrue($lead->activities()->where('type', ActivityType::FollowUpDone)->exists());
    }

    public function test_notes_and_calls_are_added_to_the_timeline(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create();

        $this->actingAs($this->owner)
            ->post(route('leads.activities.store', $lead), ['type' => 'call', 'body' => 'Asked for brochure'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Asked for brochure', $lead->activities()->where('type', ActivityType::Call)->value('body'));
        $this->assertNotNull($lead->fresh()->last_contacted_at);
    }

    public function test_agents_cannot_delete_bulk_edit_import_or_export(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->delete(route('leads.destroy', $lead))->assertForbidden();
        $this->actingAs($this->agent)->post(route('leads.bulk'), ['ids' => [$lead->id], 'action' => 'delete'])->assertForbidden();
        $this->actingAs($this->agent)->get(route('leads.csv.download'))->assertForbidden();
        $this->actingAs($this->agent)->post(route('leads.csv.upload'), [])->assertForbidden();
    }

    public function test_bulk_assign_and_status_change(): void
    {
        $leads = Lead::factory()->count(3)->forCompany($this->company)->create();
        $ids = $leads->pluck('id')->all();

        $this->actingAs($this->owner)
            ->post(route('leads.bulk'), ['ids' => $ids, 'action' => 'assign', 'assigned_to' => $this->agent->id])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, Lead::query()->where('assigned_to', $this->agent->id)->count());

        $this->actingAs($this->owner)
            ->post(route('leads.bulk'), ['ids' => $ids, 'action' => 'status', 'status' => 'contacted'])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, Lead::query()->where('status', 'contacted')->count());
    }

    public function test_filters_narrow_the_list(): void
    {
        Lead::factory()->forCompany($this->company)->create(['name' => 'Priya Nair', 'status' => LeadStatus::Interested]);
        Lead::factory()->forCompany($this->company)->create(['name' => 'Rahul Verma', 'status' => LeadStatus::New, 'assigned_to' => $this->agent->id]);

        $this->actingAs($this->owner)->get(route('leads.index', ['status' => 'interested']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 1)->where('leads.data.0.name', 'Priya Nair'));

        $this->actingAs($this->owner)->get(route('leads.index', ['q' => 'rahul']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 1));

        $this->actingAs($this->owner)->get(route('leads.index', ['agent' => 'unassigned']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 1)->where('leads.data.0.name', 'Priya Nair'));
    }

    public function test_export_downloads_the_visible_leads_as_csv(): void
    {
        Lead::factory()->forCompany($this->company)->create(['name' => 'Priya Nair']);
        Lead::factory()->create(['name' => 'Outsider Person']);

        $csv = $this->actingAs($this->owner)->get(route('leads.csv.download'))->assertOk()->streamedContent();

        $this->assertStringContainsString('Priya Nair', $csv);
        $this->assertStringNotContainsString('Outsider Person', $csv);
    }

    public function test_import_creates_valid_rows_and_reports_the_rest(): void
    {
        Lead::factory()->forCompany($this->company)->create(['mobile' => '+919820041123']);

        $csv = implode("\n", [
            'Name,Mobile,Email,Budget From,Budget To,Property Category,Source,Status,Assigned To Email,Next Follow Up',
            "Kavya Reddy,9004018392,kavya@example.in,\"1,20,00,000\",\"1,40,00,000\",Residential,Website,Interested,{$this->agent->email},10/01/2030 11:00",
            'Duplicate Person,+91 98200 41123,,,,,,,,',
            'No Mobile,,,,,,,,,',
            'Aditya Joshi,9819933120,,,,Commercial,Referral,,,',
            'Aditya Again,9819933120,,,,,,,,',
        ]);

        $file = UploadedFile::fake()->createWithContent('leads.csv', $csv);

        $this->actingAs($this->owner)
            ->post(route('leads.csv.upload'), ['file' => $file])
            ->assertRedirect(route('leads.index'));

        // One lead existed before; Kavya and Aditya were imported; three rows were skipped.
        $this->assertSame(3, Lead::query()->count());

        $kavya = Lead::query()->where('name', 'Kavya Reddy')->sole();
        $this->assertSame(LeadStatus::Interested, $kavya->status);
        $this->assertSame($this->agent->id, $kavya->assigned_to);
        $this->assertSame(1_20_00_000 * 100, $kavya->budget_from);
        $this->assertTrue($kavya->activities()->where('type', ActivityType::Imported)->exists());
    }

    public function test_users_without_a_company_get_one_on_first_visit(): void
    {
        $user = User::factory()->create();

        // The new group has no paid plan yet, so the owner is sent to Subscription to pay.
        $this->actingAs($user)->get(route('leads.index'))->assertRedirect(route('subscription.index'));

        $this->assertNotNull($user->fresh()->company_id);
        $this->assertSame(UserRole::Owner, $user->fresh()->role);
        $this->assertSame(GroupStatus::Pending, $user->fresh()->company->status);
    }
}
