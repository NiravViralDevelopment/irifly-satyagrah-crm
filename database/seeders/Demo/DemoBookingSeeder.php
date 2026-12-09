<?php

namespace Database\Seeders\Demo;

use App\Actions\Bookings\BookingPayments;
use App\Actions\Bookings\SaveBooking;
use App\Enums\CustomerType;
use App\Enums\PropertyStatus;
use App\Enums\ReceiptStatus;
use App\Models\Booking;
use App\Models\BookingActivity;
use App\Models\BookingPayment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sales with money moving through them: on-time buyers, buyers behind on an
 * instalment by a few weeks or several months, a cheque waiting to clear, one
 * that bounced, a sale with no schedule yet, a registered sale paid by a home
 * loan, and a cancellation with a refund. Made through the same actions as the
 * booking screens, so units, receipts and the ledger all agree.
 */
final class DemoBookingSeeder
{
    /** Construction-linked: label, percent of the sale, days after booking. */
    private const CONSTRUCTION_LINKED = [
        ['On booking', 10, 0],
        ['On agreement', 20, 30],
        ['On plinth', 15, 90],
        ['On 5th floor slab', 15, 150],
        ['On 10th floor slab', 15, 210],
        ['On finishes', 15, 330],
        ['On possession', 10, 540],
    ];

    /** Ready to move: a tenth on booking, the rest at registration. */
    private const READY = [
        ['On booking', 10, 0],
        ['On registration', 90, 45],
    ];

    /**
     * project, booked days ago, status, discount ₹, other charges ₹, token ₹, token mode, schedule,
     * payments [cumulative % of the sale reached, days after booking, mode, status], person, extra
     */
    private const SALES = [
        ['Lakeview Towers', 150, 'agreement_signed', 0, 3_50_000, 2_00_000, 'upi', 'clp',
            [[10, 3, 'bank_transfer', null], [30, 32, 'bank_transfer', null], [45, 92, 'loan', null]], 0, ['agreement' => 30]],
        ['Lakeview Towers', 125, 'booked', 1_00_000, 3_50_000, 1_00_000, 'cash', 'clp',
            [[10, 4, 'cheque', 'cleared'], [20, 40, 'bank_transfer', null]], 1, []],
        ['Skyline Heights', 100, 'registered', 0, 2_00_000, 2_00_000, 'upi', 'ready',
            [[10, 2, 'bank_transfer', null], [100, 44, 'loan', null]], 2, ['agreement' => 10, 'registered' => 45]],
        ['Palm Grove', 75, 'booked', 2_00_000, 0, 5_00_000, 'bank_transfer', 'clp',
            [[10, 5, 'bank_transfer', null]], 3, []],
        ['Lakeview Towers', 40, 'agreement_signed', 0, 3_50_000, 2_00_000, 'upi', 'clp',
            [[10, 2, 'bank_transfer', null], [30, 21, 'cheque', 'cleared']], 1, ['agreement' => 20]],
        ['Skyline Heights', 20, 'booked', 0, 2_00_000, 1_50_000, 'upi', 'ready',
            [[10, 6, 'bank_transfer', null]], 2, []],
        ['Palm Grove', 8, 'booked', 0, 0, 3_00_000, 'bank_transfer', 'clp',
            [[10, 6, 'cheque', 'pending']], 3, []],
        ['Lakeview Towers', 3, 'booked', 0, 3_50_000, 2_00_000, 'upi', null, [], 0, []],
        ['Skyline Heights', 5, 'booked', 1_50_000, 2_00_000, 2_00_000, 'card', 'ready',
            [[10, 1, 'bank_transfer', null]], 3, ['discount_reason' => 'Festive offer']],
        ['Lakeview Towers', 200, 'agreement_signed', 0, 3_50_000, 2_00_000, 'upi', 'clp',
            [[10, 3, 'bank_transfer', null], [25, 35, 'bank_transfer', null], [40, 95, 'loan', null], [45, 190, 'cheque', 'bounced']], 0, ['agreement' => 32]],
        ['Skyline Heights', 60, 'booked', 0, 2_00_000, 2_00_000, 'upi', 'ready', [], 1, ['cancel' => 40, 'refund' => 1_75_000]],
    ];

    public function __construct(
        private SaveBooking $bookings,
        private BookingPayments $payments,
    ) {}

    /**
     * @param  list<User>  $team
     */
    public function run(Company $company, User $owner, array $team): int
    {
        if (Booking::query()->where('company_id', $company->id)->exists()) {
            return 0;
        }

        $tz = $company->timezone ?: 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->startOfDay();
        $people = $team === [] ? [$owner] : $team;
        $customers = $this->customers($company);

        if ($customers === []) {
            return 0;
        }

        $added = 0;

        foreach (self::SALES as $i => [$projectName, $daysAgo, $status, $discount, $other, $token, $tokenMode, $schedule, $paid, $person, $extra]) {
            $unit = $this->freeUnit($company, $projectName);

            if ($unit === null) {
                continue;
            }

            $bookedOn = $today->subDays($daysAgo);
            $agreementValue = (int) $unit->price;
            $customer = $customers[$i % count($customers)];
            $assignee = $people[$person % count($people)];

            $booking = $this->bookings->create([
                'property_id' => $unit->id,
                'customer_id' => $customer->id,
                'status' => $status,
                'booked_on' => $bookedOn->toDateString(),
                'agreement_value' => $agreementValue,
                'discount' => $discount * 100,
                'discount_reason' => $extra['discount_reason'] ?? ($discount > 0 ? 'Early bird pricing' : null),
                'other_charges' => $other * 100,
                'token_amount' => $token * 100,
                'token_paid_on' => $bookedOn->toDateString(),
                'token_mode' => $tokenMode,
                'token_reference' => $tokenMode === 'cash' ? null : 'TXN'.(482_731 + $i * 7_919),
                'agreement_on' => isset($extra['agreement']) ? $bookedOn->addDays($extra['agreement'])->toDateString() : null,
                'agreement_number' => isset($extra['agreement']) ? sprintf('AGR/%s/%s/%03d', $this->initials($projectName), $bookedOn->format('Y'), 11 + $i) : null,
                'registered_on' => isset($extra['registered']) ? $bookedOn->addDays($extra['registered'])->toDateString() : null,
                'assigned_to' => $assignee->id,
                'notes' => $i % 3 === 0 ? 'Prefers a higher floor. Home loan from SBI in process.' : null,
            ], $owner);

            if ($schedule !== null) {
                $this->payments->setSchedule($booking, $this->schedule($booking->net_value, $bookedOn, $schedule === 'clp' ? self::CONSTRUCTION_LINKED : self::READY), $owner);
            }

            $this->pay($booking, $bookedOn, $paid, $owner);

            if (isset($extra['cancel'])) {
                $cancelledOn = $bookedOn->addDays($extra['cancel']);
                $this->bookings->cancel($booking, 'Buyer moved to another city for work.', (int) ($extra['refund'] ?? 0) * 100, $cancelledOn->addDays(5)->toDateString(), $owner);
                $booking->forceFill(['cancelled_on' => $cancelledOn])->save();
            }

            $this->backdate($booking, $bookedOn);
            $added++;
        }

        return $added;
    }

    /**
     * Each instalment a share of the sale, in whole rupees; the last one takes
     * what rounding left over, so the schedule adds up to the sale exactly.
     *
     * @param  list<array{0: string, 1: int, 2: int}>  $plan
     * @return list<array{label: string, amount: int, due_on: string|null}>
     */
    private function schedule(int $net, CarbonImmutable $bookedOn, array $plan): array
    {
        $rows = [];
        $left = $net;

        foreach ($plan as $n => [$label, $percent, $days]) {
            $amount = $n === count($plan) - 1 ? $left : intdiv($net * $percent, 100 * 100) * 100;
            $left -= $amount;
            $rows[] = ['label' => $label, 'amount' => $amount, 'due_on' => $bookedOn->addDays($days)->toDateString()];
        }

        return $rows;
    }

    /**
     * Payments that bring what has cleared up to a share of the sale.
     *
     * @param  list<array{0: int, 1: int, 2: string, 3: string|null}>  $plan
     */
    private function pay(Booking $booking, CarbonImmutable $bookedOn, array $plan, User $by): void
    {
        $cleared = fn (): int => (int) BookingPayment::query()->where('booking_id', $booking->id)
            ->where('status', ReceiptStatus::Cleared)->sum('amount');

        foreach ($plan as $n => [$percent, $days, $mode, $status]) {
            $amount = intdiv($booking->net_value * $percent, 100 * 100) * 100 - $cleared();

            // A bounced or waiting cheque is for a fixed slice, not a top-up.
            if ($status === 'bounced' || $status === 'pending') {
                $amount = intdiv($booking->net_value * 5, 100 * 100) * 100;
            }

            if ($amount <= 0) {
                continue;
            }

            $paidOn = $bookedOn->addDays($days);
            $payment = $this->payments->record($booking, [
                'amount' => $amount,
                'paid_on' => $paidOn->toDateString(),
                'mode' => $mode,
                'instrument' => match ($mode) {
                    'cheque' => (string) (204_118 + $n * 37 + $booking->id),
                    'bank_transfer' => 'UTR'.(80_214_600 + $booking->id * 31 + $n),
                    'loan' => 'Disbursement '.($n + 1),
                    default => null,
                },
                'bank' => match ($mode) {
                    'cheque', 'loan' => ['HDFC Bank', 'State Bank of India', 'ICICI Bank'][($booking->id + $n) % 3],
                    default => null,
                },
                'status' => $status === 'bounced' ? 'pending' : $status,
                'notes' => $mode === 'loan' ? 'Home loan disbursement' : null,
            ], $by);

            if ($status === 'bounced') {
                $this->payments->setStatus($payment, ReceiptStatus::Bounced, $by);
            }
        }
    }

    /** Timestamps that match the sale's own dates, so its history reads true. */
    private function backdate(Booking $booking, CarbonImmutable $bookedOn): void
    {
        $at = $bookedOn->setTime(11, 0)->utc();

        DB::table('bookings')->where('id', $booking->id)->update(['created_at' => $at, 'updated_at' => $at]);

        $paidOn = [];
        foreach (BookingPayment::query()->where('booking_id', $booking->id)->get() as $payment) {
            $when = CarbonImmutable::parse($payment->paid_on->toDateString(), $bookedOn->getTimezone())->setTime(15, 30)->utc();
            DB::table('booking_payments')->where('id', $payment->id)->update(['created_at' => $when, 'updated_at' => $when]);
            $paidOn[$payment->id] = $when;
        }

        foreach (BookingActivity::query()->where('booking_id', $booking->id)->get() as $activity) {
            $paymentId = is_array($activity->meta) ? ($activity->meta['payment_id'] ?? null) : null;
            $when = is_int($paymentId) && isset($paidOn[$paymentId]) ? $paidOn[$paymentId] : $at;

            DB::table('booking_activities')->where('id', $activity->id)->update(['created_at' => $when, 'updated_at' => $when]);
        }
    }

    /** @return list<Customer> */
    private function customers(Company $company): array
    {
        $buyers = Customer::query()->where('company_id', $company->id)
            ->whereIn('type', [CustomerType::Buyer->value, CustomerType::Investor->value])
            ->orderBy('id')->get()->all();

        return array_values($buyers !== [] ? $buyers : Customer::query()->where('company_id', $company->id)->orderBy('id')->get()->all());
    }

    /** An unsold, priced unit in the project, past the few the sample project marks as taken. */
    private function freeUnit(Company $company, string $projectName): ?Property
    {
        $project = Project::query()->where('company_id', $company->id)->where('name', $projectName)->first();

        if ($project === null) {
            return null;
        }

        return Property::query()->where('company_id', $company->id)
            ->where('project_id', $project->id)
            ->whereNotNull('unit_number')
            ->where('status', PropertyStatus::Available->value)
            ->where('price', '>', 0)
            ->orderBy('id')
            ->skip(8)
            ->first();
    }

    private function initials(string $name): string
    {
        return implode('', array_map(fn (string $w): string => strtoupper($w[0]), explode(' ', $name)));
    }
}
