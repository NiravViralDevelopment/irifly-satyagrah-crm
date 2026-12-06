<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Platform\ApplyPayment;
use App\Actions\Platform\PaymentQuote;
use App\Enums\BillingCycle;
use App\Enums\GroupStatus;
use App\Enums\Module;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use App\Notifications\SubscriptionNotice;
use App\Support\Audit;
use App\Support\IndianInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * A group's account, as the super admin controls it: plan and period, status
 * (suspend, reactivate, cancel), module access, and payments taken directly.
 */
class GroupAccountController extends Controller
{
    /** Change the plan, billing cycle, end date or extra users without a payment. */
    public function subscription(Request $request, Company $group): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', Rule::exists('plans', 'id')],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            'phase' => ['required', Rule::in(['trial', 'active'])],
            'ends_on' => ['required', 'date'],
            'extra_users' => ['required', 'integer', 'min:0', 'max:500'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $plan = Plan::query()->findOrFail($data['plan_id']);
        $ends = CarbonImmutable::parse($data['ends_on'])->endOfDay();
        $trial = $data['phase'] === 'trial';
        $before = [
            'plan' => $group->plan?->name,
            'ends' => ($trial ? $group->trial_ends_at : $group->current_period_ends_at)?->toDateString(),
            'extra_users' => $group->extra_users,
        ];

        $group->forceFill([
            'plan_id' => $plan->id,
            'billing_cycle' => BillingCycle::from($data['billing_cycle']),
            'status' => in_array($group->status, [GroupStatus::Suspended, GroupStatus::Cancelled], true)
                ? $group->status
                : ($trial ? GroupStatus::Trial : GroupStatus::Active),
            'trial_ends_at' => $trial ? $ends : $group->trial_ends_at,
            'current_period_ends_at' => $trial ? $group->current_period_ends_at : $ends,
            'extra_users' => (int) $data['extra_users'],
        ])->save();

        Audit::log('group.subscription_changed', "Subscription of {$group->name} set to {$plan->name}, ".($trial ? 'trial' : 'paid')." until {$ends->format('d M Y')}".(! empty($data['note']) ? ": {$data['note']}" : ''), $group, [
            'before' => $before,
            'after' => ['plan' => $plan->name, 'ends' => $ends->toDateString(), 'extra_users' => (int) $data['extra_users']],
        ]);

        $this->toast('Subscription updated.');

        return back();
    }

    public function status(Request $request, Company $group): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['suspend', 'reactivate', 'cancel'])],
            'reason' => ['required_unless:action,reactivate', 'nullable', 'string', 'max:255'],
        ], ['reason.required_unless' => 'Give a reason. The group sees it on its paused screen.']);

        $group->forceFill(match ($data['action']) {
            'suspend' => ['status' => GroupStatus::Suspended, 'status_reason' => $data['reason']],
            'cancel' => ['status' => GroupStatus::Cancelled, 'status_reason' => $data['reason']],
            'reactivate' => [
                'status' => $group->current_period_ends_at !== null ? GroupStatus::Active : GroupStatus::Trial,
                'status_reason' => null,
            ],
        })->save();

        $label = ['suspend' => 'suspended', 'cancel' => 'cancelled', 'reactivate' => 'reactivated'][$data['action']];
        Audit::log("group.{$label}", "{$group->name} {$label}".(! empty($data['reason']) ? ": {$data['reason']}" : ''), $group);

        if ($data['action'] === 'suspend') {
            SubscriptionNotice::sendToGroup($group, SubscriptionNotice::SUSPENDED);
        }

        $this->toast("{$group->name} {$label}.");

        return back();
    }

    /** Switch modules on or off for this group, on top of its plan. */
    public function modules(Request $request, Company $group): RedirectResponse
    {
        $data = $request->validate([
            'overrides' => ['present', 'array'],
            'overrides.*' => [Rule::in(['plan', 'on', 'off'])],
        ]);

        $overrides = [];

        foreach ($data['overrides'] as $key => $value) {
            if (Module::tryFrom((string) $key) !== null && $value !== 'plan') {
                $overrides[$key] = $value === 'on';
            }
        }

        $group->forceFill(['module_overrides' => $overrides ?: null])->save();
        Audit::log('group.modules_changed', "Module access of {$group->name} changed", $group, ['overrides' => $overrides]);

        $this->toast('Module access saved.');

        return back();
    }

    /** A payment taken directly (cash, bank transfer, cheque, UPI): recorded as paid and the period extended. */
    public function payment(Request $request, Company $group, ApplyPayment $apply): RedirectResponse
    {
        $request->merge(['amount' => IndianInput::rupees($request->input('amount'))]);

        $data = $request->validate([
            'plan_id' => ['required', Rule::exists('plans', 'id')],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            'periods' => ['required', 'integer', 'min:1', 'max:36'],
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'transaction_reference' => ['nullable', 'string', 'max:60'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['amount.required' => 'Enter the amount received, before GST.']);

        $plan = Plan::query()->findOrFail($data['plan_id']);
        $cycle = BillingCycle::from($data['billing_cycle']);

        $payment = PaymentQuote::transaction(fn (): Payment => Payment::query()->create([
            'company_id' => $group->id,
            'reference' => PaymentQuote::nextReference(),
            'plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'billing_cycle' => $cycle,
            'months' => $cycle->months() * (int) $data['periods'],
            ...PaymentQuote::fromAmount((int) $data['amount'] * 100),
            'method' => PaymentMethod::from($data['method']),
            'status' => PaymentStatus::Submitted,
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'paid_at' => CarbonImmutable::parse($data['paid_on']),
            'requested_by' => $request->user()->id,
            'notes' => $data['notes'] ?? null,
        ]));

        $apply->handle($payment, $request->user());

        $this->toast("Payment {$payment->reference} recorded. {$group->name} is paid until {$payment->fresh()->period_end?->format('d M Y')}.");

        return back();
    }
}
