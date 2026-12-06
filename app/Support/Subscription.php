<?php

namespace App\Support;

use App\Enums\GroupStatus;
use App\Enums\SubscriptionPhase;
use App\Models\Company;
use Carbon\CarbonInterface;

/**
 * Where a group's subscription stands today, from its status and dates:
 * a paid period (or trial) runs until its end date, then a grace period of a few
 * days (Platform settings) lets the group keep working while it renews, then
 * the CRM closes until a payment is verified. Data is never deleted.
 */
final class Subscription
{
    private function __construct(
        public readonly SubscriptionPhase $phase,
        public readonly ?CarbonInterface $endsAt,
        public readonly ?CarbonInterface $graceEndsAt,
    ) {}

    public static function for(Company $company): self
    {
        $status = $company->status ?? GroupStatus::Trial;

        if ($status === GroupStatus::Suspended) {
            return new self(SubscriptionPhase::Suspended, null, null);
        }

        if ($status === GroupStatus::Cancelled) {
            return new self(SubscriptionPhase::Cancelled, null, null);
        }

        $trial = $status === GroupStatus::Trial;
        $endsAt = $trial ? $company->trial_ends_at : $company->current_period_ends_at;
        $running = $trial ? SubscriptionPhase::Trial : SubscriptionPhase::Active;

        if ($endsAt === null) {
            return new self($running, null, null);
        }

        $graceEndsAt = $endsAt->copy()->addDays(Platform::graceDays());

        return match (true) {
            now()->lessThanOrEqualTo($endsAt) => new self($running, $endsAt, $graceEndsAt),
            now()->lessThanOrEqualTo($graceEndsAt) => new self(SubscriptionPhase::Grace, $endsAt, $graceEndsAt),
            default => new self(SubscriptionPhase::Expired, $endsAt, $graceEndsAt),
        };
    }

    public function allowsAccess(): bool
    {
        return $this->phase->allowsAccess();
    }

    /** Whole days until the paid period or trial ends (negative once it has ended). */
    public function daysLeft(): ?int
    {
        return $this->endsAt === null ? null : (int) floor(now()->startOfDay()->diffInDays($this->endsAt->copy()->startOfDay(), false));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'phase' => $this->phase->value,
            'label' => $this->phase->label(),
            'tone' => $this->phase->tone(),
            'endsAt' => $this->endsAt?->toIso8601String(),
            'graceEndsAt' => $this->graceEndsAt?->toIso8601String(),
            'daysLeft' => $this->daysLeft(),
            'allowsAccess' => $this->allowsAccess(),
        ];
    }
}
