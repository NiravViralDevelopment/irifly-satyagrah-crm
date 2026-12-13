<?php

namespace App\Models;

use App\Enums\AdPlatform;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A group's link to one ad platform. Google Ads posts each lead to the
 * group's webhook with the key shown in Settings; demo groups can also
 * receive sample leads and spend, labelled as demo, from any platform.
 *
 * @property int $id
 * @property int $company_id
 * @property AdPlatform $platform
 * @property bool $enabled
 * @property bool $demo
 * @property string|null $webhook_key
 * @property CarbonInterface|null $last_lead_at
 * @property CarbonInterface|null $last_test_at
 */
class AdConnection extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id'];

    protected $attributes = ['enabled' => false, 'demo' => false];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'platform' => AdPlatform::class,
            'enabled' => 'boolean',
            'demo' => 'boolean',
            'last_lead_at' => 'datetime',
            'last_test_at' => 'datetime',
        ];
    }

    /** The group's connection to the platform, or a fresh unsaved one. */
    public static function forCompany(int $companyId, AdPlatform $platform): self
    {
        return self::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('platform', $platform->value)
            ->first()
            ?? (new self)->forceFill(['company_id' => $companyId, 'platform' => $platform]);
    }

    /** The switched-on Google Ads connection that owns this key. Works without a signed-in user. */
    public static function forKey(string $key): ?self
    {
        if (strlen($key) < 20) {
            return null;
        }

        $found = self::query()->withoutGlobalScopes()
            ->where('platform', AdPlatform::GoogleAds->value)
            ->where('webhook_key', $key)
            ->first();

        return $found !== null && hash_equals((string) $found->webhook_key, $key) ? $found : null;
    }

    public static function newKey(): string
    {
        return Str::random(40);
    }

    /** Sample leads and spend may arrive: switched on in demo mode, in a demo group. */
    public function runsDemo(): bool
    {
        return $this->exists && $this->enabled && $this->demo
            && (bool) Company::query()->whereKey($this->company_id)->value('is_demo');
    }
}
