<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A group's cloud telephony account (Exotel). The API key and token are stored
 * encrypted and never sent to the browser. The webhook token in the URLs given
 * to Exotel tells us which group a call belongs to.
 *
 * @property int $id
 * @property int $company_id
 * @property string $provider
 * @property bool $enabled
 * @property string|null $account_sid
 * @property string|null $api_key
 * @property string|null $api_token
 * @property string $subdomain
 * @property string|null $caller_id
 * @property string $webhook_token
 * @property bool $record_calls
 * @property bool $transcribe_calls
 * @property bool $missed_call_follow_ups
 * @property bool $leads_from_unknown_callers
 */
class TelephonySetting extends Model
{
    use BelongsToCompany;

    /** The regions Exotel offers, by API host. */
    public const SUBDOMAINS = [
        'api.exotel.com' => 'Singapore (api.exotel.com)',
        'api.in.exotel.com' => 'Mumbai (api.in.exotel.com)',
    ];

    protected $guarded = ['id', 'company_id', 'webhook_token'];

    protected $hidden = ['api_key', 'api_token', 'webhook_token'];

    protected $attributes = [
        'provider' => 'exotel',
        'enabled' => false,
        'subdomain' => 'api.exotel.com',
        'record_calls' => true,
        'transcribe_calls' => true,
        'missed_call_follow_ups' => true,
        'leads_from_unknown_callers' => true,
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'enabled' => 'boolean',
            'api_key' => 'encrypted',
            'api_token' => 'encrypted',
            'record_calls' => 'boolean',
            'transcribe_calls' => 'boolean',
            'missed_call_follow_ups' => 'boolean',
            'leads_from_unknown_callers' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TelephonySetting $setting): void {
            $setting->webhook_token = $setting->webhook_token ?: Str::random(48);
        });
    }

    /** The current group's settings, or a fresh unsaved row. */
    public static function forCompany(int $companyId): self
    {
        return self::query()->withoutGlobalScopes()->where('company_id', $companyId)->first()
            ?? (new self)->forceFill(['company_id' => $companyId]);
    }

    /** Turned on with everything needed to place a call. */
    public function isReady(): bool
    {
        return $this->exists && $this->enabled && $this->isReadyToEnable();
    }

    /** Every detail needed to place a call is filled in. */
    public function isReadyToEnable(): bool
    {
        return filled($this->account_sid) && filled($this->api_key) && filled($this->api_token) && filled($this->caller_id);
    }
}
