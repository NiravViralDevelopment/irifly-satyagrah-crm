<?php

namespace App\Models;

use App\Enums\AdPlatform;
use App\Enums\LeadSource;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property string $name
 * @property string $code lower-case letters, digits and hyphens
 * @property LeadSource $source
 * @property AdPlatform|null $ad_platform
 * @property string|null $ad_campaign_id the campaign's ID in the ad platform
 * @property string|null $phone_number a company number (ExoPhone) used only in this campaign's ads, +91 form
 * @property CarbonInterface|null $starts_on
 * @property CarbonInterface|null $ends_on
 * @property int $spend paise
 * @property CarbonInterface|null $spend_synced_at set once spend comes in day by day from the ad platform
 * @property bool $is_active
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Campaign extends Model
{
    use BelongsToCompany;
    use BelongsToProject;

    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'source' => LeadSource::class,
            'ad_platform' => AdPlatform::class,
            'spend_synced_at' => 'datetime',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'spend' => 'integer',
            'is_active' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * @return HasMany<Call, $this>
     */
    public function calls(): HasMany
    {
        return $this->hasMany(Call::class);
    }

    /**
     * @return HasMany<CampaignSpend, $this>
     */
    public function spends(): HasMany
    {
        return $this->hasMany(CampaignSpend::class);
    }

    /** The campaign an ad platform's lead or spend belongs to, by the platform's campaign ID. Works without a signed-in user. */
    public static function forAd(int $companyId, AdPlatform $platform, ?string $adCampaignId): ?self
    {
        if ($adCampaignId === null || trim($adCampaignId) === '') {
            return null;
        }

        return self::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('ad_platform', $platform->value)
            ->where('ad_campaign_id', trim($adCampaignId))
            ->orderByDesc('is_active')
            ->latest('id')
            ->first();
    }

    /** The active campaign whose own phone number was dialled, if any. Works without a signed-in user. */
    public static function forLine(int $companyId, ?string $number): ?self
    {
        if ($number === null || $number === '') {
            return null;
        }

        return self::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('phone_number', $number)
            ->where('is_active', true)
            ->first();
    }

    /** "Diwali 2026 - Facebook" => "diwali-2026-facebook", made unique in the group. */
    public static function codeFor(string $name, int $companyId, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($name), 34, '') ?: 'campaign';
        $code = $base;

        for ($n = 2; self::query()->withoutGlobalScopes()->where('company_id', $companyId)->where('code', $code)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $n++) {
            $code = $base.'-'.$n;
        }

        return $code;
    }

    /**
     * Every campaign, active ones first, as {value: id, label, source, active}
     * for lead forms (which offer the active ones) and filters (which offer all).
     *
     * @return list<array{value: string, label: string, source: string, active: bool}>
     */
    public static function choices(): array
    {
        return array_values(self::query()
            ->orderByDesc('is_active')
            ->latest('id')
            ->get(['id', 'name', 'source', 'is_active'])
            ->map(fn (self $c): array => ['value' => (string) $c->id, 'label' => $c->name, 'source' => $c->source->value, 'active' => $c->is_active])
            ->all());
    }
}
