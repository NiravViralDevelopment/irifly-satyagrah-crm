<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use App\Enums\PropertyStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A shareable price list for a project, or for every listing in the group.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property string $title
 * @property string $token
 * @property string|null $notes
 * @property bool $show_booked
 * @property bool $is_active
 * @property int $views
 * @property CarbonInterface|null $last_viewed_at
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class PriceList extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    protected $guarded = ['id', 'company_id', 'token', 'views', 'last_viewed_at'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'show_booked' => 'boolean',
            'is_active' => 'boolean',
            'views' => 'integer',
            'last_viewed_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $list): void {
            $list->token ??= Str::random(40);
        });
    }

    public function url(): string
    {
        return route('price-list.show', $this->token);
    }

    /**
     * The units the list shows: on sale now, plus taken ones when it says so.
     * Works without anyone signed in.
     *
     * @return Builder<Property>
     */
    public function units(): Builder
    {
        $statuses = $this->show_booked
            ? [PropertyStatus::Available, PropertyStatus::Booked, PropertyStatus::Sold]
            : [PropertyStatus::Available];

        return Property::query()->withoutGlobalScopes()
            ->where('company_id', $this->company_id)
            ->whereNull('deleted_at')
            ->when($this->project_id !== null, fn (Builder $q) => $q->where('project_id', $this->project_id))
            ->whereIn('status', $statuses);
    }

    /**
     * Brochures for the list: the group's own files in the Brochure category,
     * for this project or for the whole group.
     *
     * @return Builder<Document>
     */
    public function brochures(): Builder
    {
        return Document::query()->withoutGlobalScopes()
            ->where('company_id', $this->company_id)
            ->where('category', DocumentCategory::Brochure)
            ->whereNull('lead_id')->whereNull('customer_id')->whereNull('property_id')->whereNull('booking_id')
            ->when($this->project_id !== null, fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNull('project_id')->orWhere('project_id', $this->project_id)))
            ->orderBy('name');
    }
}
