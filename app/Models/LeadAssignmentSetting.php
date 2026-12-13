<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * A group's rule for handing out new leads automatically.
 *
 * @property int $id
 * @property int $company_id
 * @property bool $enabled
 * @property list<int>|null $user_ids
 * @property int|null $max_open_leads
 * @property int|null $last_user_id
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class LeadAssignmentSetting extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id', 'last_user_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'enabled' => 'boolean',
            'user_ids' => 'array',
            'max_open_leads' => 'integer',
            'last_user_id' => 'integer',
        ];
    }

    /** The group's rule, or a new, switched-off one. Works without a signed-in user. */
    public static function forCompany(int $companyId): self
    {
        $setting = self::query()->withoutGlobalScopes()->where('company_id', $companyId)->first();

        if ($setting === null) {
            $setting = new self(['enabled' => false, 'user_ids' => []]);
            $setting->forceFill(['company_id' => $companyId]);
        }

        return $setting;
    }

    /** @return list<int> */
    public function userIds(): array
    {
        return array_map('intval', $this->user_ids ?? []);
    }
}
