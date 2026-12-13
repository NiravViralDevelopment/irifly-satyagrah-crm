<?php

namespace Tests\Feature\Reports;

use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\DailySalesReport;
use App\Reports\DailySalesSummary;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DailySalesReportTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $manager;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create(['name' => 'Skyline Realty']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->manager = User::factory()->inCompany($this->company, UserRole::Manager)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    public function test_managers_get_the_days_numbers_and_agents_do_not(): void
    {
        Notification::fake();
        Lead::factory()->forCompany($this->company)->create(['source' => LeadSource::Facebook, 'rating' => LeadRating::Hot]);
        Lead::factory()->forCompany($this->company)->create(['source' => LeadSource::Facebook, 'assigned_to' => $this->agent->id]);
        Lead::factory()->forCompany($this->company)->create(['created_at' => now()->subDays(3)]);

        $this->artisan('irifly:daily-sales-report')->assertSuccessful();

        Notification::assertSentTo([$this->owner, $this->manager], DailySalesReport::class, function (DailySalesReport $n): bool {
            return $n->numbers['newLeads'] === 2 && $n->numbers['hotLeads'] === 1 && $n->numbers['unassigned'] === 1
                && $n->numbers['sources'] === [['label' => 'Facebook', 'count' => 2]];
        });
        Notification::assertNotSentTo($this->agent, DailySalesReport::class);

        $mail = (new DailySalesReport('Skyline Realty', DailySalesSummary::for($this->company, CarbonImmutable::now())))->toMail($this->owner);
        $this->assertSame('Today at Skyline Realty: 2 new leads', $mail->subject);
        $this->assertStringContainsString('2 new leads, 1 hot (mostly Facebook 2)', implode("\n", $mail->introLines));
    }

    public function test_quiet_days_and_groups_that_switched_it_off_get_nothing(): void
    {
        Notification::fake();

        $this->artisan('irifly:daily-sales-report')->assertSuccessful();
        Notification::assertNothingSent();

        Lead::factory()->forCompany($this->company)->create();
        $this->actingAs($this->owner)->patch(route('group.emails.update'), ['daily_sales_report' => false])->assertSessionHasNoErrors();
        $this->assertFalse($this->company->refresh()->daily_sales_report);

        $this->artisan('irifly:daily-sales-report')->assertSuccessful();
        Notification::assertNothingSent();

        $this->actingAs($this->agent)->patch(route('group.emails.update'), ['daily_sales_report' => true])->assertForbidden();
    }
}
