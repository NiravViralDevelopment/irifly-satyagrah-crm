<?php

namespace App\Http\Presenters;

use App\Enums\BillingCycle;
use App\Enums\Module;
use App\Enums\PaymentMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\PropertyType;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Support\UnitNumbers;
use App\Models\Property;
use App\Support\Platform;
use App\Support\Upi;
use Illuminate\Support\Carbon;

/**
 * Shapes plans, groups, payments and audit entries for the super admin and
 * subscription pages (resources/js/types/platform.ts). Money in paise.
 */
final class PlatformPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function plan(Plan $plan, bool $withUsage = false): array
    {
        return [
            'id' => $plan->id,
            'code' => $plan->code,
            'name' => $plan->name,
            'description' => $plan->description,
            'monthlyPrice' => $plan->monthly_price,
            'yearlyPrice' => $plan->yearly_price,
            'userLimit' => $plan->user_limit,
            'projectLimit' => $plan->project_limit,
            'modules' => $plan->modules ?? [],
            'isActive' => $plan->is_active,
            'isPublic' => $plan->is_public,
            'sortOrder' => $plan->sort_order,
            'groups' => $withUsage ? (int) ($plan->companies_count ?? 0) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function group(Company $company): array
    {
        return [
            'id' => $company->id,
            'name' => $company->name,
            'city' => $company->city,
            'email' => $company->email,
            'phone' => $company->phone,
            'plan' => $company->plan ? ['id' => $company->plan->id, 'name' => $company->plan->name, 'code' => $company->plan->code] : null,
            'billingCycle' => ['value' => $company->billing_cycle->value, 'label' => $company->billing_cycle->label()],
            'status' => ['value' => $company->status->value, 'label' => $company->status->label()],
            'subscription' => $company->subscription()->toArray(),
            'users' => (int) ($company->active_users_count ?? $company->activeUserCount()),
            'userLimit' => $company->userLimit(),
            'projects' => (int) ($company->projects_count ?? 0),
            'projectLimit' => $company->projectLimit(),
            'lastActiveAt' => isset($company->last_active_at) ? Carbon::parse($company->last_active_at)->toIso8601String() : null,
            'createdAt' => $company->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function payment(Payment $payment, bool $withGroup = false): array
    {
        return [
            'id' => $payment->id,
            'reference' => $payment->reference,
            'planName' => $payment->plan_name,
            'billingCycle' => ['value' => $payment->billing_cycle->value, 'label' => $payment->billing_cycle->label()],
            'months' => $payment->months,
            'amount' => $payment->amount,
            'total' => $payment->total,
            'method' => ['value' => $payment->method->value, 'label' => $payment->method->label()],
            'status' => ['value' => $payment->status->value, 'label' => $payment->status->label(), 'tone' => $payment->status->tone()],
            'transactionReference' => $payment->transaction_reference,
            'hasProof' => $payment->proof_path !== null,
            'periodStart' => $payment->period_start?->toDateString(),
            'periodEnd' => $payment->period_end?->toDateString(),
            'paidAt' => $payment->paid_at?->toIso8601String(),
            'submittedAt' => $payment->submitted_at?->toIso8601String(),
            'verifiedAt' => $payment->verified_at?->toIso8601String(),
            'verifiedBy' => $payment->verifier?->name,
            'requestedBy' => $payment->requester?->name,
            'rejectionReason' => $payment->rejection_reason,
            'notes' => $payment->notes,
            'createdAt' => $payment->created_at->toIso8601String(),
            'group' => $withGroup && $payment->company ? ['id' => $payment->company->id, 'name' => $payment->company->name] : null,
        ];
    }

    /**
     * What the payer needs: the UPI link for the QR and the payee details.
     *
     * @return array<string, mixed>
     */
    public static function upi(Payment $payment): array
    {
        return [
            'link' => Upi::link($payment),
            'vpa' => Platform::get('upi_vpa'),
            'payee' => Platform::get('upi_payee_name') ?: Platform::get('business_name'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function project(Project $project): array
    {
        return [
            'id' => $project->id,
            'name' => $project->name,
            'code' => $project->code,
            'type' => ['value' => $project->type->value, 'label' => $project->type->label()],
            'units' => [
                'type' => $project->unit_type,
                'typeLabel' => PropertyType::tryFrom((string) $project->unit_type)?->label(),
                // The number the next new card gets.
                'next' => UnitNumbers::next(
                    array_values(array_map(strval(...), Property::query()->where('project_id', $project->id)->whereNotNull('unit_number')->pluck('unit_number')->all())),
                    1,
                )[0],
            ],
            'status' => ['value' => $project->status->value, 'label' => $project->status->label(), 'tone' => $project->status->tone()],
            'locality' => $project->locality,
            'city' => $project->city,
            'address' => $project->address,
            'reraNumber' => $project->rera_number,
            'totalUnits' => $project->total_units,
            'possessionDate' => $project->possession_date?->toDateString(),
            'description' => $project->description,
            'counts' => [
                'listings' => (int) ($project->properties_count ?? 0),
                'available' => (int) ($project->available_count ?? 0),
                'leads' => (int) ($project->leads_count ?? 0),
                'inquiries' => (int) ($project->inquiries_count ?? 0),
            ],
            'members' => $project->relationLoaded('members')
                ? $project->members->map(fn ($u): array => ['id' => $u->id, 'name' => $u->name, 'initials' => $u->initials(), 'avatar' => $u->avatar])->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function audit(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'action' => $log->action,
            'summary' => $log->summary,
            'by' => $log->user->name ?? 'Irifly',
            'group' => $log->company ? ['id' => $log->company->id, 'name' => $log->company->name] : null,
            'ip' => $log->ip,
            'at' => $log->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'modules' => Module::options(),
            'billingCycles' => BillingCycle::options(),
            'paymentMethods' => PaymentMethod::options(),
            'projectTypes' => ProjectType::options(),
            'projectStatuses' => ProjectStatus::options(),
            'unitTypes' => array_map(
                fn (PropertyType $t): array => ['value' => $t->value, 'label' => $t->label(), 'hasBedrooms' => $t->hasBedrooms()],
                PropertyType::cases(),
            ),
        ];
    }
}
