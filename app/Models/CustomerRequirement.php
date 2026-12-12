<?php

namespace App\Models;

use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Enums\RequirementStatus;
use App\Enums\RequirementTimeline;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\CarbonInterface;

/**
 * Something a customer wants: to buy, rent, sell or rent out a property.
 * For selling and renting out, the money fields hold the expected price or rent.
 *
 * @property int $id
 * @property int $company_id
 * @property int $customer_id
 * @property RequirementIntent $intent
 * @property PropertyCategory|null $property_category
 * @property PropertyType|null $property_type
 * @property int|null $bedrooms
 * @property int|null $budget_from  paise
 * @property int|null $budget_to  paise
 * @property int|null $area_from  sq ft
 * @property int|null $area_to  sq ft
 * @property string|null $locations
 * @property RequirementTimeline|null $timeline
 * @property bool|null $loan_required
 * @property string|null $notes
 * @property RequirementStatus $status
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class CustomerRequirement extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id', 'customer_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'customer_id' => 'integer',
            'intent' => RequirementIntent::class,
            'property_category' => PropertyCategory::class,
            'property_type' => PropertyType::class,
            'bedrooms' => 'integer',
            'budget_from' => 'integer',
            'budget_to' => 'integer',
            'area_from' => 'integer',
            'area_to' => 'integer',
            'timeline' => RequirementTimeline::class,
            'loan_required' => 'boolean',
            'status' => RequirementStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** "3 BHK flat / apartment in Powai, Andheri" style one-line summary for timelines. */
    public function summary(): string
    {
        $what = $this->property_type?->label() ?? $this->property_category?->label() ?? 'property';
        $bhk = $this->bedrooms ? "{$this->bedrooms} BHK " : '';
        $where = $this->locations ? " in {$this->locations}" : '';

        return mb_strtolower($this->intent->label()).' '.$bhk.mb_strtolower($what).$where;
    }
}
