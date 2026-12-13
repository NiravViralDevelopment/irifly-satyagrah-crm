<?php

namespace App\Models;

use App\Enums\WhatsAppTrigger;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * A group's WhatsApp Business account and which automatic messages are on.
 * The demo provider, allowed only for demo groups, records messages without
 * sending them. The API key is stored encrypted and never sent to the browser.
 *
 * @property int $id
 * @property int $company_id
 * @property string $provider
 * @property bool $enabled
 * @property string|null $sender_number
 * @property string|null $api_key
 * @property string|null $account_id
 * @property bool $visit_confirmation
 * @property bool $visit_reminder
 * @property bool $booking_confirmation
 * @property bool $payment_receipt
 * @property bool $daily_report
 */
class WhatsAppSetting extends Model
{
    use BelongsToCompany;

    protected $table = 'whatsapp_settings';

    protected $guarded = ['id', 'company_id'];

    protected $hidden = ['api_key'];

    protected $attributes = [
        'provider' => 'demo',
        'enabled' => false,
        'visit_confirmation' => true,
        'visit_reminder' => true,
        'booking_confirmation' => true,
        'payment_receipt' => true,
        'daily_report' => true,
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'enabled' => 'boolean',
            'api_key' => 'encrypted',
            'visit_confirmation' => 'boolean',
            'visit_reminder' => 'boolean',
            'booking_confirmation' => 'boolean',
            'payment_receipt' => 'boolean',
            'daily_report' => 'boolean',
        ];
    }

    /** The group's settings, or a fresh unsaved row. */
    public static function forCompany(int $companyId): self
    {
        return self::query()->withoutGlobalScopes()->where('company_id', $companyId)->first()
            ?? (new self)->forceFill(['company_id' => $companyId]);
    }

    /** Messages can go out: switched on with a provider the group may use. */
    public function isReady(): bool
    {
        if (! $this->exists || ! $this->enabled) {
            return false;
        }

        return $this->isDemo()
            ? (bool) Company::query()->whereKey($this->company_id)->value('is_demo')
            : filled($this->api_key) && filled($this->sender_number);
    }

    public function isDemo(): bool
    {
        return $this->provider === 'demo';
    }

    /** Whether this automatic message is switched on. */
    public function sends(WhatsAppTrigger $trigger): bool
    {
        return $trigger !== WhatsAppTrigger::Manual && $this->isReady() && (bool) $this->getAttribute($trigger->value);
    }
}
