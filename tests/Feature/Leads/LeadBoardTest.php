<?php

namespace Tests\Feature\Leads;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeadBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_board_has_a_column_per_status_with_counts(): void
    {
        $company = Company::factory()->create();
        $owner = User::factory()->inCompany($company, UserRole::Owner)->create();
        Lead::factory()->forCompany($company)->count(3)->create(['status' => LeadStatus::New]);
        Lead::factory()->forCompany($company)->create(['status' => LeadStatus::Negotiation]);
        Lead::factory()->forCompany(Company::factory()->create())->count(2)->create(['status' => LeadStatus::New]);

        $this->actingAs($owner)->get(route('leads.board'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('leads/board')
                ->has('columns', count(LeadStatus::cases()))
                ->where('columns.0.status.value', 'new')
                ->where('columns.0.count', 3)
                ->has('columns.0.leads', 3)
                ->where('columns.4.status.value', 'negotiation')
                ->where('columns.4.count', 1));
    }

    public function test_agents_see_only_their_own_leads_on_the_board(): void
    {
        $company = Company::factory()->create();
        $agent = User::factory()->inCompany($company)->create();
        Lead::factory()->forCompany($company)->create(['status' => LeadStatus::New, 'assigned_to' => $agent->id]);
        Lead::factory()->forCompany($company)->count(2)->create(['status' => LeadStatus::New]);

        $this->actingAs($agent)->get(route('leads.board'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('columns.0.count', 1)
                ->has('columns.0.leads', 1));
    }

    public function test_board_filters_apply(): void
    {
        $company = Company::factory()->create();
        $owner = User::factory()->inCompany($company, UserRole::Owner)->create();
        Lead::factory()->forCompany($company)->create(['status' => LeadStatus::New, 'source' => 'website']);
        Lead::factory()->forCompany($company)->create(['status' => LeadStatus::New, 'source' => 'referral']);

        $this->actingAs($owner)->get(route('leads.board', ['source' => 'referral']))
            ->assertInertia(fn (Assert $page) => $page->where('columns.0.count', 1));
    }
}
