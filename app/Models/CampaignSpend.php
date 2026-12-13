<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * What a campaign spent on one day, as its ad platform reported it. The
 * spend typed in before syncing began is kept as one manual row.
 *
 * @property int $id
 * @property int $company_id
 * @property int $campaign_id
 * @property CarbonInterface $spent_on
 * @property int $amount paise
 * @property string $source google_ads, meta or manual
 * @property bool $is_demo
 */
class CampaignSpend extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'campaign_id' => 'integer',
            'spent_on' => 'date',
            'amount' => 'integer',
            'is_demo' => 'boolean',
        ];
    }
}
