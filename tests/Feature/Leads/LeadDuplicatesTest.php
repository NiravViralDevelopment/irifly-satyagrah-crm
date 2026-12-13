<?php

namespace Tests\Feature\Leads;

use App\Enums\ActivityType;
use App\Enums\FollowUpStatus;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeadDuplicatesTest extends TestCase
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

    public function test_a_lead_with_an_email_already_used_is_saved_with_a_warning(): void
    {
        Lead::factory()->forCompany($this->company)->create(['name' => 'Asha Rao', 'email' => 'asha@example.in']);

        $this->actingAs($this->owner)->post(route('leads.store'), [
            'name' => 'Asha R',
            'mobile' => '9811111111',
            'email' => 'ASHA@example.in',
            'source' => 'website',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Lead::query()->count());
        $flash = session('inertia.flash_data') ?? session()->all();
        $this->assertStringContainsString('Possible duplicate: Asha Rao', json_encode($flash, JSON_THROW_ON_ERROR));
    }

    public function test_the_lead_page_shows_leads_and_customers_who_may_be_the_same_person(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create(['email' => 'ravi@example.in', 'mobile' => '+919822222222']);
        $twin = Lead::factory()->forCompany($this->company)->create(['email' => 'ravi@example.in']);
        $customer = Customer::factory()->forCompany($this->company)->create(['alternate_mobile' => '+919822222222']);
        Lead::factory()->forCompany($this->company)->create(['email' => 'someone@example.in']);
        Lead::factory()->forCompany(Company::factory()->onPlan('business')->create())->create(['email' => 'ravi@example.in']);

        $this->actingAs($this->owner)->get(route('leads.show', $lead))
            ->assertInertia(fn (Assert $page) => $page
                ->has('duplicates.leads', 1)
                ->where('duplicates.leads.0.id', $twin->id)
                ->where('duplicates.leads.0.canMerge', true)
                ->has('duplicates.customers', 1)
                ->where('duplicates.customers.0.id', $customer->id)
                ->where('duplicates.customers.0.sameMobile', true));

        $this->actingAs($this->owner)->get(route('leads.index', ['dup' => '1']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 2));
    }

    public function test_the_customer_a_lead_became_is_not_a_duplicate(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['mobile' => '+919833333333']);
        $lead = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919833333333', 'customer_id' => $customer->id]);

        $this->actingAs($this->owner)->get(route('leads.show', $lead))
            ->assertInertia(fn (Assert $page) => $page->has('duplicates.customers', 0));
        $this->actingAs($this->owner)->get(route('leads.index', ['dup' => '1']))
            ->assertInertia(fn (Assert $page) => $page->has('leads.data', 0));
    }

    public function test_merging_moves_everything_across_and_deletes_the_duplicate(): void
    {
        $keep = Lead::factory()->forCompany($this->company)->create([
            'name' => 'Ravi Shah', 'email' => 'ravi@example.in', 'budget_to' => null, 'notes' => null,
            'created_at' => now()->subDays(2),
        ]);
        $dupe = Lead::factory()->forCompany($this->company)->create([
            'name' => 'Ravi S', 'email' => 'ravi@example.in', 'budget_to' => 9_000_000_00, 'notes' => 'Wants 3BHK',
            'assigned_to' => $this->agent->id, 'created_at' => now()->subDays(10),
        ]);
        $dupe->log(ActivityType::Note, $this->owner, 'Called once');
        $followUp = new FollowUp(['type' => 'call', 'due_at' => now()->addDay(), 'status' => FollowUpStatus::Pending]);
        $followUp->forceFill(['company_id' => $this->company->id, 'lead_id' => $dupe->id, 'assigned_to' => $this->agent->id])->save();

        $this->actingAs($this->owner)->post(route('leads.merge', $keep), ['duplicate_id' => $dupe->id])
            ->assertRedirect(route('leads.show', $keep));

        $keep->refresh();
        $this->assertSoftDeleted($dupe);
        $this->assertSame(9_000_000_00, $keep->budget_to);
        $this->assertSame($this->agent->id, $keep->assigned_to);
        $this->assertStringContainsString('Wants 3BHK', (string) $keep->notes);
        $this->assertSame($keep->id, $followUp->refresh()->lead_id);
        $this->assertNotNull($keep->next_follow_up_at);
        $this->assertTrue($keep->activities()->where('body', 'Called once')->exists());
        $this->assertTrue($keep->activities()->where('type', ActivityType::Merged)->exists());
        $this->assertTrue($keep->created_at->lt(now()->subDays(9)), 'Dates from the first contact.');
    }

    public function test_a_converted_duplicate_makes_the_kept_lead_converted(): void
    {
        $keep = Lead::factory()->forCompany($this->company)->create(['status' => LeadStatus::Contacted]);
        $dupe = Lead::factory()->forCompany($this->company)->create(['status' => LeadStatus::Converted, 'converted_at' => now()]);

        $this->actingAs($this->owner)->post(route('leads.merge', $keep), ['duplicate_id' => $dupe->id]);

        $this->assertSame(LeadStatus::Converted, $keep->refresh()->status);
    }

    public function test_only_managers_merge_and_only_within_their_group(): void
    {
        $keep = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $dupe = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->post(route('leads.merge', $keep), ['duplicate_id' => $dupe->id])->assertForbidden();

        $outside = Lead::factory()->forCompany(Company::factory()->onPlan('business')->create())->create();
        $this->actingAs($this->owner)->post(route('leads.merge', $keep), ['duplicate_id' => $outside->id])->assertNotFound();

        $this->actingAs($this->owner)->post(route('leads.merge', $keep), ['duplicate_id' => $keep->id])->assertSessionHasErrors('duplicate_id');
        $this->assertSame(2, Lead::query()->count());
    }
}
