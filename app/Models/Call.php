<?php

namespace App\Models;

use App\Enums\CallDirection;
use App\Enums\CallStatus;
use App\Enums\CallStep;
use App\Enums\VisitInterest;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A phone call made or received through the group's cloud telephony account,
 * with its recording, transcript and AI summary once they are ready.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property int|null $lead_id
 * @property int|null $customer_id
 * @property int|null $campaign_id the campaign whose own number was dialled
 * @property int|null $user_id
 * @property CallDirection $direction
 * @property CallStatus $status
 * @property string $provider
 * @property string|null $provider_call_id
 * @property string $customer_number
 * @property string|null $agent_number
 * @property string|null $line_number the company number (ExoPhone) the customer dialled
 * @property CarbonInterface $started_at
 * @property CarbonInterface|null $answered_at
 * @property CarbonInterface|null $ended_at
 * @property int|null $duration_seconds
 * @property int|null $talk_seconds
 * @property string|null $recording_url
 * @property string|null $recording_path
 * @property CallStep|null $recording_status
 * @property CallStep|null $transcript_status
 * @property string|null $transcript_job_id
 * @property string|null $transcript
 * @property string|null $transcript_language
 * @property string|null $summary
 * @property string|null $key_points
 * @property VisitInterest|null $interest
 * @property string|null $next_step
 * @property string|null $processing_error
 * @property string|null $notes
 * @property int|null $follow_up_id
 * @property CarbonInterface|null $logged_at
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class Call extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'lead_id' => 'integer',
            'customer_id' => 'integer',
            'campaign_id' => 'integer',
            'user_id' => 'integer',
            'follow_up_id' => 'integer',
            'created_by' => 'integer',
            'duration_seconds' => 'integer',
            'talk_seconds' => 'integer',
            'direction' => CallDirection::class,
            'status' => CallStatus::class,
            'recording_status' => CallStep::class,
            'transcript_status' => CallStep::class,
            'interest' => VisitInterest::class,
            'started_at' => 'datetime',
            'answered_at' => 'datetime',
            'ended_at' => 'datetime',
            'logged_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /** @return BelongsTo<User, $this> */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The customer profile if there is one, otherwise the lead. */
    public function subject(): Lead|Customer|null
    {
        return $this->customer ?? $this->lead;
    }

    public function hasRecording(): bool
    {
        return $this->recording_status === CallStep::Done && $this->recording_path !== null;
    }

    /** @return list<string> */
    public function keyPoints(): array
    {
        return array_values(array_filter(array_map(
            fn (string $line): string => trim(ltrim(trim($line), "-•* \t")),
            preg_split('/\R/', (string) $this->key_points) ?: [],
        )));
    }

    /**
     * Managers and above see every call; sales agents the calls they were on
     * and calls about leads and customers they look after. Project limits apply.
     *
     * @param  Builder<Call>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);

        if ($user->canManageLeads()) {
            return;
        }

        $query->where(fn (Builder $q) => $q->where('user_id', $user->id)
            ->orWhereHas('lead', fn (Builder $l) => $l->where('assigned_to', $user->id))
            ->orWhereHas('customer', fn (Builder $c) => $c->where('assigned_to', $user->id)));
    }

    /**
     * Incoming calls nobody answered and nobody has called back since.
     *
     * @param  Builder<Call>  $query
     */
    public function scopeMissedNotReturned(Builder $query): void
    {
        $query->where('direction', CallDirection::Inbound)
            ->where('status', CallStatus::Missed)
            ->whereNotExists(fn ($later) => $later->from('calls as returned')
                ->whereColumn('returned.company_id', 'calls.company_id')
                ->whereColumn('returned.customer_number', 'calls.customer_number')
                ->whereColumn('returned.started_at', '>', 'calls.started_at')
                ->where('returned.status', CallStatus::Completed->value));
    }
}
