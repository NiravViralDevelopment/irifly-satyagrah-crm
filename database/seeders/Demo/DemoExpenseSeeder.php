<?php

namespace Database\Seeders\Demo;

use App\Enums\ExpenseCategory;
use App\Enums\ExpenseStatus;
use App\Enums\PaymentMode;
use App\Models\Company;
use App\Models\Expense;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Three months of office and sales spending, with a few claims from the
 * sales team still waiting for approval and one sent back.
 */
final class DemoExpenseSeeder
{
    /** months back, day, category, what for, paid to, rupees, mode, by agent, status */
    private const EXPENSES = [
        [0, 2, ExpenseCategory::Marketing, 'Facebook and Instagram lead ads', 'Meta Platforms', 45000, PaymentMode::Card, false, ExpenseStatus::Approved],
        [0, 3, ExpenseCategory::Rent, 'Sales office rent', 'Shree Properties', 60000, PaymentMode::BankTransfer, false, ExpenseStatus::Approved],
        [0, 4, ExpenseCategory::Marketing, 'Property portal listing pack', '99acres', 28000, PaymentMode::BankTransfer, false, ExpenseStatus::Approved],
        [0, 5, ExpenseCategory::Travel, 'Fuel for weekend site visits', 'HP petrol pump', 3200, PaymentMode::Upi, true, ExpenseStatus::Pending],
        [0, 6, ExpenseCategory::Hospitality, 'Lunch with the Deshpande family', 'Vaishali Restaurant', 2450, PaymentMode::Upi, true, ExpenseStatus::Pending],
        [0, 6, ExpenseCategory::Utilities, 'Office internet and phones', 'Airtel', 4800, PaymentMode::BankTransfer, false, ExpenseStatus::Approved],
        [0, 7, ExpenseCategory::Brokerage, 'Channel partner commission, unit booked', 'Prime Realty Partners', 85000, PaymentMode::BankTransfer, false, ExpenseStatus::Approved],
        [0, 8, ExpenseCategory::Office, 'Brochure printing, 500 copies', 'Print Hub', 12500, PaymentMode::Upi, false, ExpenseStatus::Approved],
        [0, 9, ExpenseCategory::Travel, 'Cab for client pickup', 'Uber', 860, PaymentMode::Upi, true, ExpenseStatus::Rejected],
        [1, 2, ExpenseCategory::Marketing, 'Facebook and Instagram lead ads', 'Meta Platforms', 38000, PaymentMode::Card, false, ExpenseStatus::Approved],
        [1, 3, ExpenseCategory::Rent, 'Sales office rent', 'Shree Properties', 60000, PaymentMode::BankTransfer, false, ExpenseStatus::Approved],
        [1, 10, ExpenseCategory::Salaries, 'Sales incentives for last month', 'Sales team', 72000, PaymentMode::BankTransfer, false, ExpenseStatus::Approved],
        [1, 14, ExpenseCategory::Legal, 'Agreement registration charges', 'Sub-registrar office', 18500, PaymentMode::DemandDraft, false, ExpenseStatus::Approved],
        [1, 18, ExpenseCategory::Software, 'CRM subscription', 'Irifly Technologies', 3999, PaymentMode::Upi, false, ExpenseStatus::Approved],
        [1, 21, ExpenseCategory::Hospitality, 'Site visit refreshments', 'Local caterer', 4200, PaymentMode::Cash, true, ExpenseStatus::Approved],
        [2, 3, ExpenseCategory::Rent, 'Sales office rent', 'Shree Properties', 60000, PaymentMode::BankTransfer, false, ExpenseStatus::Approved],
        [2, 5, ExpenseCategory::Marketing, 'Hoarding near the highway', 'City Outdoor Ads', 95000, PaymentMode::Cheque, false, ExpenseStatus::Approved],
        [2, 12, ExpenseCategory::Office, 'Office chairs for the sales desk', 'Furniture Mart', 21000, PaymentMode::Upi, false, ExpenseStatus::Approved],
    ];

    /**
     * @param  list<User>  $team
     */
    public function run(Company $company, User $owner, array $team): int
    {
        if (Expense::withTrashed()->where('company_id', $company->id)->exists()) {
            return 0;
        }

        $tz = $company->timezone ?: 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->startOfDay();
        $agents = $team === [] ? [$owner] : $team;
        $project = Project::query()->where('company_id', $company->id)->orderBy('id')->value('id');
        $added = 0;

        foreach (self::EXPENSES as $i => [$monthsBack, $day, $category, $title, $paidTo, $rupees, $mode, $byAgent, $status]) {
            $month = $today->startOfMonth()->subMonthsNoOverflow($monthsBack);
            $date = $month->addDays(min($day, $month->daysInMonth) - 1);

            if ($date->greaterThan($today)) {
                $date = $today;
            }

            $by = $byAgent ? $agents[$i % count($agents)] : $owner;
            $expense = new Expense;
            $expense->forceFill([
                'company_id' => $company->id,
                'project_id' => in_array($category, [ExpenseCategory::Marketing, ExpenseCategory::Brokerage], true) ? $project : null,
                'reference' => 'EXP-'.str_pad((string) ($added + 1), 4, '0', STR_PAD_LEFT),
                'spent_on' => $date->toDateString(),
                'category' => $category,
                'title' => $title,
                'paid_to' => $paidTo,
                'amount' => $rupees * 100,
                'paid_mode' => $mode,
                'status' => $status,
                'review_note' => $status === ExpenseStatus::Rejected ? 'Attach the trip receipt and send again.' : null,
                'reviewed_by' => $status === ExpenseStatus::Pending ? null : $owner->id,
                'reviewed_at' => $status === ExpenseStatus::Pending ? null : $date->addDay()->utc(),
                'created_by' => $by->id,
                'created_at' => $date->setTime(18, 0)->utc(),
                'updated_at' => $date->setTime(18, 0)->utc(),
            ])->save();
            $added++;
        }

        return $added;
    }
}
