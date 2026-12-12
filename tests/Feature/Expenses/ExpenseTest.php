<?php

namespace Tests\Feature\Expenses;

use App\Enums\ExpenseStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->company = Company::factory()->onPlan('enterprise')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create();
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create();
    }

    private function record(User $as, array $fields = []): Expense
    {
        $this->actingAs($as)->post(route('expenses.store'), [
            'title' => 'Facebook ads, December',
            'category' => 'marketing',
            'amount' => '12,500',
            'spent_on' => now('Asia/Kolkata')->toDateString(),
            ...$fields,
        ])->assertSessionHasNoErrors();

        return Expense::query()->latest('id')->firstOrFail();
    }

    public function test_a_managers_expense_is_approved_and_counted(): void
    {
        $expense = $this->record($this->owner, ['receipt' => UploadedFile::fake()->create('bill.pdf', 100, 'application/pdf')]);

        $this->assertSame('EXP-0001', $expense->reference);
        $this->assertSame(1_250_000, $expense->amount, 'Kept in paise.');
        $this->assertSame(ExpenseStatus::Approved, $expense->status);
        Storage::disk('local')->assertExists((string) $expense->receipt_path);

        $this->actingAs($this->owner)->get(route('expenses.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('expenses/index')
                ->where('summary.approved', 1_250_000)
                ->where('summary.byCategory.0.value', 'marketing'));
    }

    public function test_an_agents_claim_waits_for_approval_and_can_be_rejected_then_resent(): void
    {
        $claim = $this->record($this->agent, ['title' => 'Fuel for site visits', 'category' => 'travel', 'amount' => '1,800']);
        $this->assertSame(ExpenseStatus::Pending, $claim->status);

        $this->actingAs($this->agent)->post(route('expenses.review', $claim), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($this->owner)->post(route('expenses.review', $claim), ['decision' => 'rejected'])->assertSessionHasErrors('note');
        $this->actingAs($this->owner)->post(route('expenses.review', $claim), ['decision' => 'rejected', 'note' => 'Attach the bill'])->assertSessionHasNoErrors();
        $this->assertSame(ExpenseStatus::Rejected, $claim->refresh()->status);

        $this->actingAs($this->agent)->post(route('expenses.update', $claim), [
            'title' => 'Fuel for site visits',
            'category' => 'travel',
            'amount' => '1,800',
            'spent_on' => $claim->spent_on->toDateString(),
            'receipt' => UploadedFile::fake()->image('fuel.jpg'),
        ])->assertSessionHasNoErrors();
        $this->assertSame(ExpenseStatus::Pending, $claim->refresh()->status, 'Editing a rejected claim sends it back.');

        $this->actingAs($this->owner)->post(route('expenses.review', $claim), ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(ExpenseStatus::Approved, $claim->refresh()->status);

        $this->actingAs($this->agent)->post(route('expenses.update', $claim), [
            'title' => 'Changed after approval',
            'category' => 'travel',
            'amount' => '9,999',
            'spent_on' => $claim->spent_on->toDateString(),
        ])->assertForbidden();
    }

    public function test_agents_see_only_their_own_claims(): void
    {
        $this->record($this->owner);
        $this->record($this->agent, ['title' => 'Client lunch', 'category' => 'hospitality', 'amount' => '2,400']);

        $this->actingAs($this->agent)->get(route('expenses.index'))
            ->assertInertia(fn (Assert $page) => $page->has('expenses.data', 1)->where('expenses.data.0.title', 'Client lunch'));
    }

    public function test_bad_input_is_explained(): void
    {
        $this->actingAs($this->owner)->post(route('expenses.store'), [
            'title' => '',
            'category' => 'marketing',
            'amount' => 'lots',
            'spent_on' => now()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors(['title', 'amount', 'spent_on']);
    }

    public function test_the_month_downloads_as_a_spreadsheet(): void
    {
        $this->record($this->owner, ['title' => '=HYPERLINK("x")']);

        $csv = $this->actingAs($this->owner)->get(route('expenses.download'))->assertOk()->streamedContent();

        $this->assertStringContainsString('EXP-0001', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv, 'Formulas are defused.');
        $this->assertStringContainsString('12500.00', $csv);
    }

    public function test_business_plan_groups_see_the_locked_page(): void
    {
        $business = Company::factory()->onPlan('business')->create();
        $owner = User::factory()->inCompany($business, UserRole::Owner)->create();

        $this->actingAs($owner)->get(route('expenses.index'))
            ->assertInertia(fn (Assert $page) => $page->component('module-locked'));
    }
}
