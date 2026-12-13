<?php

namespace App\Models;

use App\Enums\AdPlatform;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One lead form filled in on an ad platform, as it arrived: which lead it
 * made or added to, its campaign and the answers. Recorded once per
 * platform lead ID, so a lead sent twice does not make two leads.
 *
 * @property int $id
 * @property int $company_id
 * @property AdPlatform $platform
 * @property string $external_id
 * @property int|null $lead_id
 * @property int|null $campaign_id
 * @property string|null $name
 * @property string|null $mobile
 * @property string|null $form_name
 * @property string|null $ad_campaign_id
 * @property string $outcome created, repeat or skipped
 * @property array<string, string>|null $answers
 * @property bool $is_demo
 * @property CarbonInterface $received_at
 */
class AdLead extends Model
{
    use BelongsToCompany;

    public const CREATED = 'created';

    public const REPEAT = 'repeat';

    public const SKIPPED = 'skipped';

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'platform' => AdPlatform::class,
            'lead_id' => 'integer',
            'campaign_id' => 'integer',
            'answers' => 'array',
            'is_demo' => 'boolean',
            'received_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
