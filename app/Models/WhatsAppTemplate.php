<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * A WhatsApp message template. Each group starts with the built-in ones and can
 * reword them. {name}, {company} and the other placeholders are filled in when
 * a message is sent. With a real account, the wording must match a template
 * WhatsApp has approved for the number.
 *
 * @property int $id
 * @property int $company_id
 * @property string $key
 * @property string $name
 * @property string $body
 * @property string $category
 */
class WhatsAppTemplate extends Model
{
    use BelongsToCompany;

    protected $table = 'whatsapp_templates';

    protected $guarded = ['id', 'company_id'];

    /**
     * The built-in templates. Automatic messages use the one with their own key.
     *
     * @var array<string, array{name: string, category: string, manual: bool, body: string}>
     */
    public const DEFAULTS = [
        'follow_up' => [
            'name' => 'Checking in',
            'category' => 'marketing',
            'manual' => true,
            'body' => 'Hello {name}, this is {agent} from {company}. Just checking in about your home search. Is this a good time to talk, or shall I call you later?',
        ],
        'after_call' => [
            'name' => 'Thanks for your time',
            'category' => 'utility',
            'manual' => true,
            'body' => "Hello {name}, thank you for your time on the call today. As discussed, I'd be happy to show you the homes in person. Which day suits you for a site visit? - {agent}, {company}",
        ],
        'visit_invite' => [
            'name' => 'Site visit invitation',
            'category' => 'marketing',
            'manual' => true,
            'body' => 'Hello {name}, the sample flat at {project} is ready to see. We are open every day from 10 am to 7 pm, and we can arrange pickup. Shall I book a visit for you? - {agent}, {company}',
        ],
        'visit_confirmation' => [
            'name' => 'Site visit confirmation',
            'category' => 'utility',
            'manual' => false,
            'body' => 'Hello {name}, your site visit to {place} is booked for {date} at {time}. {agent} from {company} will meet you there. Reply here if you need to change the time.',
        ],
        'visit_reminder' => [
            'name' => 'Site visit reminder',
            'category' => 'utility',
            'manual' => false,
            'body' => 'Hello {name}, a reminder of your site visit to {place} tomorrow, {date} at {time}. See you there! - {company}',
        ],
        'booking_confirmation' => [
            'name' => 'Booking confirmation',
            'category' => 'utility',
            'manual' => false,
            'body' => 'Congratulations {name}! Your booking {reference} for {unit} is confirmed, at an agreement value of {amount}. Thank you for choosing {company}.',
        ],
        'payment_receipt' => [
            'name' => 'Payment receipt',
            'category' => 'utility',
            'manual' => false,
            'body' => 'Hello {name}, we have received {amount} towards booking {reference}, dated {date}. Receipt number {receipt}. Thank you. - {company}',
        ],
        'daily_report' => [
            'name' => 'Evening report',
            'category' => 'utility',
            'manual' => false,
            'body' => "Good evening {name}. Today at {company}:\n{report}",
        ],
    ];

    protected function casts(): array
    {
        return ['company_id' => 'integer'];
    }

    /** Adds any built-in template the group does not have yet. */
    public static function ensureDefaults(int $companyId): void
    {
        $have = self::query()->withoutGlobalScopes()->where('company_id', $companyId)->pluck('key')->all();

        foreach (self::DEFAULTS as $key => $template) {
            if (! in_array($key, $have, true)) {
                (new self)->forceFill([
                    'company_id' => $companyId,
                    'key' => $key,
                    'name' => $template['name'],
                    'body' => $template['body'],
                    'category' => $template['category'],
                ])->save();
            }
        }
    }

    /** The group's wording for a template, falling back to the built-in one. */
    public static function bodyFor(int $companyId, string $key): ?string
    {
        return self::query()->withoutGlobalScopes()->where('company_id', $companyId)->where('key', $key)->value('body')
            ?? (self::DEFAULTS[$key]['body'] ?? null);
    }

    /** Templates a salesperson can pick from: the built-in ones meant for sending by hand, and the group's own. */
    public function isManual(): bool
    {
        return str_starts_with($this->key, 'custom_') || (self::DEFAULTS[$this->key]['manual'] ?? false);
    }

    /**
     * Replaces {name} and the other placeholders. Unknown ones are left as they are.
     *
     * @param  array<string, string|null>  $values
     */
    public static function render(string $body, array $values): string
    {
        return (string) preg_replace_callback('/\{([a-z_]+)\}/', fn (array $m): string => array_key_exists($m[1], $values) && $values[$m[1]] !== null
            ? (string) $values[$m[1]]
            : $m[0], $body);
    }

    /** The placeholders a template may use, for the settings page. */
    public const PLACEHOLDERS = [
        'name' => "The customer's first name",
        'company' => 'Your group name',
        'agent' => 'The salesperson',
        'project' => 'The project',
        'place' => 'The project or unit being visited',
        'date' => 'The date',
        'time' => 'The time',
        'unit' => 'The unit booked',
        'reference' => 'The booking number',
        'amount' => 'The amount',
        'receipt' => 'The receipt number',
    ];
}
