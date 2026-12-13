<?php

namespace Tests\Feature\Reports;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Material;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use App\Reports\Csv;
use App\Support\CurrentProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->actingAs($this->owner);
    }

    private function today(): string
    {
        return now('Asia/Kolkata')->toDateString();
    }

    private function daysAgo(int $days): string
    {
        return now('Asia/Kolkata')->subDays($days)->toDateString();
    }

    /** A ₹50,00,000 sale today with a ₹2,00,000 token, as the booking form makes it. */
    private function sale(?int $projectId = null): Booking
    {
        $this->post(route('bookings.store'), [
            'property_id' => Property::factory()->forCompany($this->company)->create(['project_id' => $projectId])->id,
            'customer_id' => Customer::factory()->forCompany($this->company)->create(['name' => 'Asha Menon'])->id,
            'status' => 'booked',
            'booked_on' => $this->today(),
            'agreement_value' => '50,00,000',
            'token_amount' => '2,00,000',
            'token_paid_on' => $this->today(),
            'token_mode' => 'upi',
        ])->assertSessionHasNoErrors();

        return Booking::query()->latest('id')->firstOrFail();
    }

    public function test_a_starter_group_is_offered_an_upgrade(): void
    {
        $starter = Company::factory()->onPlan('starter')->create();

        $this->actingAs(User::factory()->inCompany($starter, UserRole::Owner)->create())
            ->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('module-locked')
                ->where('module.value', 'reports'));
    }

    public function test_the_reports_offered_follow_the_plan_and_the_role(): void
    {
        $this->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/index')
                ->where('report', 'leads')
                ->where('reports', fn ($reports): bool => collect($reports)->pluck('value')->all() === ['leads', 'marketing', 'sales', 'collections', 'inventory', 'team']));

        $enterprise = Company::factory()->onPlan('enterprise')->create();

        $this->actingAs(User::factory()->inCompany($enterprise, UserRole::Owner)->create())
            ->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reports', fn ($reports): bool => collect($reports)->pluck('value')->all() === ['leads', 'marketing', 'sales', 'collections', 'inventory', 'team', 'construction']));

        // Construction is for the people who run the site, not sales agents.
        $this->actingAs(User::factory()->inCompany($enterprise, UserRole::Agent)->create())
            ->get(route('reports.index', ['report' => 'construction']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('report', 'leads')
                ->where('reports', fn ($reports): bool => collect($reports)->pluck('value')->all() === ['leads', 'sales', 'collections', 'inventory', 'team']));

        $this->get(route('reports.download', 'construction'))->assertNotFound();
    }

    public function test_leads_are_counted_by_source_with_the_win_rate(): void
    {
        Lead::factory()->forCompany($this->company)->count(2)->create(['source' => LeadSource::Website]);
        Lead::factory()->forCompany($this->company)->status(LeadStatus::Converted)->create(['source' => LeadSource::Website]);
        Lead::factory()->forCompany($this->company)->status(LeadStatus::Converted)->create(['source' => LeadSource::Referral]);
        $lost = Lead::factory()->forCompany($this->company)->create(['source' => LeadSource::Website]);

        $this->patch(route('leads.status', $lost), ['status' => 'lost', 'lost_reason' => 'budget too low'])
            ->assertSessionHasNoErrors();

        $this->get(route('reports.index', ['report' => 'leads']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('data.summary.newLeads', 5)
                ->where('data.summary.converted', 2)
                ->where('data.summary.lost', 1)
                ->where('data.summary.winRate', 67)
                ->where('data.sources.0.label', 'Website')
                ->where('data.sources.0.leads', 4)
                ->where('data.sources.0.converted', 1)
                ->where('data.sources.0.lost', 1)
                ->where('data.sources.0.open', 2)
                ->where('data.sources.0.conversion', 25)
                ->where('data.lostReasons.0.label', 'Budget too low'));
    }

    public function test_sales_and_money_owed_are_reported_and_aged(): void
    {
        $sale = $this->sale();

        // 5 lakh fell due 45 days ago and only the 2 lakh token has come in.
        $this->put(route('bookings.schedule.update', $sale), ['installments' => [
            ['label' => 'On booking', 'amount' => '5,00,000', 'due_on' => $this->daysAgo(45)],
            ['label' => 'On possession', 'amount' => '45,00,000', 'due_on' => now('Asia/Kolkata')->addDays(90)->toDateString()],
        ]])->assertSessionHasNoErrors();

        $this->get(route('reports.index', ['report' => 'sales']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('data.summary.count', 1)
                ->where('data.summary.value', 50_00_000_00)
                ->where('data.bookings.0.customer', 'Asha Menon'));

        $this->get(route('reports.index', ['report' => 'collections']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('data.summary.cleared', 2_00_000_00)
                ->where('data.summary.outstanding', 48_00_000_00)
                ->where('data.summary.overdue', 3_00_000_00)
                ->where('data.summary.unscheduled', 0)
                ->where('data.ageing.1.key', '31_60')
                ->where('data.ageing.1.amount', 3_00_000_00)
                ->where('data.overdue.0.days', 45));
    }

    public function test_the_dues_download_is_a_csv_in_rupees(): void
    {
        $sale = $this->sale();

        $response = $this->get(route('reports.download', ['export' => 'dues']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('irifly-dues-as-of-', (string) $response->headers->get('Content-Disposition'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString($sale->reference, $csv);
        $this->assertStringContainsString('4800000.00', $csv);
    }

    public function test_inventory_counts_units_by_status(): void
    {
        $project = Project::factory()->create(['company_id' => $this->company->id, 'name' => 'Lakeview Towers']);
        $unit = fn (PropertyStatus $status) => Property::factory()->forCompany($this->company)
            ->create(['project_id' => $project->id, 'status' => $status, 'listing_type' => 'sell', 'price' => 60_00_000_00]);

        $unit(PropertyStatus::Available);
        $unit(PropertyStatus::Available);
        $unit(PropertyStatus::Sold);

        $this->get(route('reports.index', ['report' => 'inventory']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('data.projects.0.name', 'Lakeview Towers')
                ->where('data.projects.0.total', 3)
                ->where('data.projects.0.available', 2)
                ->where('data.projects.0.sold', 1)
                ->where('data.totals.availableValue', 1_20_00_000_00));
    }

    public function test_reports_follow_the_project_switcher(): void
    {
        $lakeview = Project::factory()->create(['company_id' => $this->company->id]);
        $palm = Project::factory()->create(['company_id' => $this->company->id]);

        Lead::factory()->forCompany($this->company)->count(3)->create(['project_id' => $lakeview->id]);
        Lead::factory()->forCompany($this->company)->count(2)->create(['project_id' => $palm->id]);

        $this->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page->where('data.summary.newLeads', 5));

        $this->withSession([CurrentProject::SESSION_KEY => $palm->id])
            ->get(route('reports.index'))
            ->assertInertia(fn (Assert $page) => $page->where('data.summary.newLeads', 2));
    }

    public function test_an_agent_sees_only_their_own_row(): void
    {
        $agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();

        $this->actingAs($agent)
            ->get(route('reports.index', ['report' => 'team']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('data.people', 1)
                ->where('data.people.0.id', $agent->id));
    }

    public function test_construction_cost_adds_labour_expenses_and_material_used(): void
    {
        $company = Company::factory()->onPlan('enterprise')->create(['timezone' => 'Asia/Kolkata']);
        $this->actingAs(User::factory()->inCompany($company, UserRole::Owner)->create());
        $project = Project::factory()->create(['company_id' => $company->id, 'name' => 'Lakeview Towers']);
        $day = $this->daysAgo(1);

        $this->post(route('construction.labour.store'), [
            'project_id' => $project->id, 'worked_on' => $day,
            'skilled' => 4, 'unskilled' => 10, 'skilled_rate' => '850', 'unskilled_rate' => '600',
        ])->assertSessionHasNoErrors();

        $this->post(route('construction.expenses.store'), [
            'project_id' => $project->id, 'category' => 'equipment', 'title' => 'JCB hire', 'amount' => '45,000', 'spent_on' => $day,
        ])->assertSessionHasNoErrors();

        $this->post(route('construction.materials.store'), [
            'name' => 'OPC 53 cement', 'unit' => 'bag', 'category' => 'cement', 'rate' => '400', 'reorder_level' => '0',
        ])->assertSessionHasNoErrors();
        $cement = Material::query()->sole();

        foreach ([['receipt', '100', '400'], ['issue', '10', null]] as [$kind, $quantity, $rate]) {
            $this->post(route('construction.stock.store'), array_filter([
                'project_id' => $project->id, 'material_id' => $cement->id, 'kind' => $kind,
                'quantity' => $quantity, 'rate' => $rate, 'happened_on' => $day,
            ], fn ($v) => $v !== null))->assertSessionHasNoErrors();
        }

        // 9,400 labour + 45,000 expenses + 10 bags at 400 = 58,400. The 100
        // bags bought are stock, not cost, until they are issued.
        $this->get(route('reports.index', ['report' => 'construction', 'range' => '30d']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('data.projects.0.name', 'Lakeview Towers')
                ->where('data.totals.labour', 9_400_00)
                ->where('data.totals.expenses', 45_000_00)
                ->where('data.totals.materials', 4_000_00)
                ->where('data.totals.cost', 58_400_00));
    }

    public function test_csv_cells_cannot_run_as_formulas(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", Csv::cell('=HYPERLINK("x")'));
        $this->assertSame("'+91 98200", Csv::cell('+91 98200'));
        $this->assertSame('-1250.00', Csv::cell('-1250.00'));
        $this->assertSame('Asha Menon', Csv::cell('Asha Menon'));
        $this->assertSame(12, Csv::cell(12));
        $this->assertSame('-0.50', Csv::rupees(-50));
        $this->assertSame('125000.05', Csv::rupees(12_500_005));
    }
}
