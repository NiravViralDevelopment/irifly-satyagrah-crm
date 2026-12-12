<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file kept against a lead, customer, listing or sale, or for the whole
 * group when none is set. The file sits on the private disk at $path.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property int|null $lead_id
 * @property int|null $customer_id
 * @property int|null $property_id
 * @property int|null $booking_id
 * @property string $name
 * @property DocumentCategory $category
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property int $size
 * @property CarbonInterface|null $expires_on
 * @property string|null $notes
 * @property int|null $uploaded_by
 * @property CarbonInterface $created_at
 */
class Document extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    /** Shown in the browser rather than downloaded. */
    public const INLINE_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'lead_id' => 'integer',
            'customer_id' => 'integer',
            'property_id' => 'integer',
            'booking_id' => 'integer',
            'uploaded_by' => 'integer',
            'size' => 'integer',
            'category' => DocumentCategory::class,
            'expires_on' => 'date',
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

    /** @return BelongsTo<Property, $this> */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** The record this file belongs to, or null for a group document. */
    public function record(): Lead|Customer|Property|Booking|null
    {
        return $this->booking ?? $this->lead ?? $this->customer ?? $this->property;
    }

    public function isGroupDocument(): bool
    {
        return $this->lead_id === null && $this->customer_id === null && $this->property_id === null && $this->booking_id === null;
    }

    public function showsInline(): bool
    {
        return in_array($this->mime, self::INLINE_TYPES, true);
    }

    /**
     * Files this person may see: everything for managers and above; for sales
     * agents, files on the leads, customers and sales they can see, every
     * listing's files, group files, and anything they uploaded.
     *
     * @param  Builder<Document>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);

        if ($user->canManageLeads()) {
            return;
        }

        $query->where(function (Builder $q) use ($user): void {
            $q->where('uploaded_by', $user->id)
                ->orWhere(fn (Builder $g) => $g->whereNull('lead_id')->whereNull('customer_id')->whereNull('property_id')->whereNull('booking_id'))
                ->orWhereHas('lead', fn ($l) => $l->visibleTo($user))
                ->orWhereHas('customer', fn ($c) => $c->visibleTo($user))
                ->orWhereHas('booking', fn ($b) => $b->visibleTo($user))
                ->orWhereHas('property', fn ($p) => $p->visibleTo($user));
        });
    }

    /**
     * Hide files whose record was deleted (records are soft deleted, so the row stays).
     *
     * @param  Builder<Document>  $query
     */
    public function scopeWithLiveRecord(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('lead_id')->orWhereHas('lead'))
            ->where(fn (Builder $q) => $q->whereNull('customer_id')->orWhereHas('customer'))
            ->where(fn (Builder $q) => $q->whereNull('property_id')->orWhereHas('property'))
            ->where(fn (Builder $q) => $q->whereNull('booking_id')->orWhereHas('booking'));
    }
}
