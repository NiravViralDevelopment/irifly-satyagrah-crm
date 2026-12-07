<?php

namespace Tests\Feature\Customers;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerProjectScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_follow_the_project_chosen_in_the_switcher(): void
    {
        $company = Company::factory()->create();
        $owner = User::factory()->inCompany($company, UserRole::Owner)->create();
        $a = Project::factory()->create(['company_id' => $company->id]);
        $b = Project::factory()->create(['company_id' => $company->id]);

        Customer::factory()->create(['company_id' => $company->id, 'name' => 'In A'])->forceFill(['project_id' => $a->id])->save();
        Customer::factory()->create(['company_id' => $company->id, 'name' => 'In B'])->forceFill(['project_id' => $b->id])->save();


        $this->actingAs($owner)->get(route('customers.index'))
            ->assertInertia(fn (Assert $page) => $page->where('customers.meta.total', 2));

        $this->actingAs($owner)->post(route('projects.choose'), ['project_id' => $a->id]);

        $this->get(route('customers.index'))
            ->assertInertia(fn (Assert $page) => $page->where('customers.meta.total', 1)->where('customers.data.0.name', 'In A'));

        $this->post(route('projects.choose'), ['project_id' => $b->id]);

        $this->get(route('customers.index'))
            ->assertInertia(fn (Assert $page) => $page->where('customers.meta.total', 1)->where('customers.data.0.name', 'In B'));
    }

    public function test_bulk_move_puts_customers_in_a_project(): void
    {
        $company = Company::factory()->create();
        $owner = User::factory()->inCompany($company, UserRole::Owner)->create();
        $project = Project::factory()->create(['company_id' => $company->id]);
        $customer = Customer::factory()->forCompany($company)->create();

        $this->actingAs($owner)
            ->post(route('customers.bulk'), ['ids' => [$customer->id], 'action' => 'project', 'project_id' => $project->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($project->id, $customer->fresh()->project_id);
    }
}
