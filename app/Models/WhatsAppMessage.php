<?php

namespace App\Models;

use App\Enums\WhatsAppStatus;
use App\Enums\WhatsAppTrigger;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A WhatsApp message to a lead, a customer or a team member. Demo messages are
 * recorded only, never sent, and are always shown as demo.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $lead_id
 * @property int|null $customer_id
 * @property int|null $recipient_user_id
 * @property int|null $sent_by
 * @property WhatsAppTrigger $trigger
 * @property string|null $template_key
 * @property string|null $related_type
 * @property int|null $related_id
 * @property string|null $recipient_name
 * @property string $to_number
 * @property string $body
 * @property WhatsAppStatus $status
 * @property string $provider
 * @property bool $is_demo
 * @property string|null $provider_message_id
 * @property string|null $error
 * @property CarbonInterface|null $sent_at
 * @property CarbonInterface|null $delivered_at
 * @property CarbonInterface|null $read_at
 * @property CarbonInterface $created_at
 */
class WhatsAppMessage extends Model
{
    use BelongsToCompany;

    protected $table = 'whatsapp_messages';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'lead_id' => 'integer',
            'customer_id' => 'integer',
            'recipient_user_id' => 'integer',
            'sent_by' => 'integer',
            'trigger' => WhatsAppTrigger::class,
            'status' => WhatsAppStatus::class,
            'is_demo' => 'boolean',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /** @return BelongsTo<User, $this> */
    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    /** @return MorphTo<Model, $this> */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Messages this user may see: all of them for owners, admins and managers;
     * agents see what they sent and messages to their own leads and customers.
     *
     * @param  Builder<WhatsAppMessage>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->canManageLeads()) {
            return;
        }

        $query->where(function (Builder $q) use ($user): void {
            $q->where('sent_by', $user->id)
                ->orWhere('recipient_user_id', $user->id)
                ->orWhereHas('lead', fn (Builder $l) => $l->where('assigned_to', $user->id))
                ->orWhereHas('customer', fn (Builder $c) => $c->where('assigned_to', $user->id));
        });
    }

    /** Moves the status forward, never back. */
    public function advance(WhatsAppStatus $status, ?CarbonInterface $at = null): void
    {
        $at ??= now();

        if ($status === WhatsAppStatus::Failed || $status->rank() <= $this->status->rank()) {
            return;
        }

        $this->status = $status;
        $this->delivered_at ??= $at;

        if ($status === WhatsAppStatus::Read) {
            $this->read_at ??= $at;
        }

        $this->save();
    }
}
