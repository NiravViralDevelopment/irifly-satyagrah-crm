<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AdLead;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Call;
use App\Models\CampaignSpend;
use App\Models\Company;
use App\Models\ConstructionMilestone;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Lead;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\SalesTarget;
use App\Models\SiteVisit;
use App\Models\StockMovement;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->company = Company::factory()->onPlan('enterprise')->create(['name' => 'Irifly Demo', 'timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create(['email' => 'demo@irifly.com']);
    }

    private function fill(): void
    {
        $this->artisan('irifly:demo-data', ['email' => 'demo@irifly.com', '--yes' => true])->assertSuccessful();
        Auth::forgetGuards();
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        return [
            'people' => User::query()->where('company_id', $this->company->id)->count(),
            'leads' => Lead::query()->count(),
            'tasks' => Task::query()->count(),
            'sales' => Booking::query()->count(),
            'receipts' => BookingPayment::query()->count(),
            'targets' => SalesTarget::query()->count(),
            'stages' => ConstructionMilestone::query()->count(),
            'materials' => Material::query()->count(),
            'orders' => PurchaseOrder::query()->count(),
            'stock' => StockMovement::query()->count(),
            'visits' => SiteVisit::query()->count(),
            'documents' => Document::query()->count(),
            'expenses' => Expense::query()->count(),
            'whatsapp' => WhatsAppMessage::query()->count(),
            'adLeads' => AdLead::query()->count(),
            'calls' => Call::query()->count(),
            'spendDays' => CampaignSpend::query()->count(),
        ];
    }

    public function test_every_section_gets_data_and_a_second_run_adds_nothing(): void
    {
        $this->fill();
        $first = $this->counts();

        $this->assertSame(5, $first['people']);
        $this->assertGreaterThanOrEqual(60, $first['leads']);
        $this->assertSame(14, $first['tasks']);
        $this->assertSame(11, $first['sales']);
        $this->assertGreaterThan(11, $first['receipts']);
        $this->assertSame(12, $first['targets']);
        $this->assertSame(16, $first['stages']);
        $this->assertSame(10, $first['materials']);
        $this->assertGreaterThanOrEqual(11, $first['orders']);
        $this->assertGreaterThan(20, $first['stock']);
        $this->assertSame(15, $first['visits']);
        $this->assertGreaterThanOrEqual(10, $first['documents']);
        $this->assertSame(18, $first['expenses']);
        $this->assertGreaterThan(30, $first['whatsapp']);
        $this->assertTrue(WhatsAppMessage::query()->where('is_demo', false)->doesntExist(), 'Every sample WhatsApp message is marked as demo.');
        $this->assertTrue($this->company->refresh()->is_demo);
        $this->assertTrue(WhatsAppSetting::forCompany($this->company->id)->isReady());
        $this->assertSame(24, $first['adLeads']);
        $this->assertSame(90, $first['spendDays'], 'Thirty days of spend on each of the three ad campaigns.');
        $this->assertTrue(AdLead::query()->where('is_demo', false)->doesntExist(), 'Every sample ad lead is marked as demo.');
        $this->assertSame(20, $first['calls']);
        $this->assertTrue(Call::query()->where('provider', '!=', 'demo')->doesntExist(), 'Every sample call is marked as demo.');
        $recorded = Call::query()->whereNotNull('recording_path')->get();
        $this->assertCount(6, $recorded);
        foreach ($recorded as $call) {
            $this->assertTrue($call->hasRecording());
            $this->assertNotNull($call->summary);
            Storage::disk('local')->assertExists((string) $call->recording_path);
        }
        $this->assertSame(6, Call::query()->whereNotNull('campaign_id')->where('direction', 'inbound')->count(), 'Incoming calls came in on the ad campaigns\' own numbers.');

        $this->fill();
        $this->assertSame($first, $this->counts());
    }

    public function test_every_screen_opens_with_the_sample_data(): void
    {
        $this->fill();
        $this->actingAs($this->owner);

        foreach ([
            'dashboard', 'leads.index', 'customers.index', 'properties.index', 'inquiries.index', 'projects.index',
            'followups.index', 'tasks.index', 'bookings.index', 'sales.index',
            'construction.index', 'construction.milestones.index', 'construction.log.index', 'construction.parties.index',
            'construction.materials.index', 'construction.stock.index', 'construction.purchases.index', 'whatsapp.index', 'whatsapp.settings.edit', 'ad-leads.edit', 'campaigns.index', 'calls.index',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        foreach (['leads', 'sales', 'collections', 'inventory', 'team', 'construction'] as $report) {
            $this->get(route('reports.index', ['report' => $report]))->assertOk();
        }

        // Nine live sales owe money: the registered one is paid in full and
        // one sale was cancelled. Some are late, and a cheque is waiting.
        $this->get(route('reports.index', ['report' => 'collections', 'range' => '30d']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('data.summary.liveSales', 9)
                ->where('data.summary.overdue', fn ($v): bool => $v > 0)
                ->where('data.summary.pending', fn ($v): bool => $v > 0)
                ->where('data.ageing', fn ($rows): bool => collect($rows)->where('amount', '>', 0)->count() >= 3));

        $this->get(route('construction.index'))
            ->assertInertia(fn (Assert $page) => $page->where('summary.late', fn ($v): bool => $v >= 1));
    }

    public function test_no_sample_person_can_sign_in(): void
    {
        $this->fill();

        foreach (User::query()->whereKeyNot($this->owner->id)->get() as $person) {
            $this->assertFalse(Hash::check('password', $person->password));
            $this->assertStringEndsWith('@demo.irifly.com', $person->email);
        }
    }

    public function test_a_group_that_is_not_a_demo_is_refused(): void
    {
        $real = Company::factory()->onPlan('business')->create(['name' => 'Bhavya Group']);
        User::factory()->inCompany($real, UserRole::Owner)->create(['email' => 'owner@bhavya.in']);

        $this->artisan('irifly:demo-data', ['email' => 'owner@bhavya.in', '--yes' => true])->assertFailed();

        $this->assertSame(0, Lead::query()->where('company_id', $real->id)->count());
    }
}
