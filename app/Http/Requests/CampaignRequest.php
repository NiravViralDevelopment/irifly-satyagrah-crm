<?php

namespace App\Http\Requests;

use App\Enums\AdPlatform;
use App\Enums\LeadSource;
use App\Models\Campaign;
use App\Models\User;
use App\Support\IndianInput;
use App\Support\ProjectField;
use App\Telephony\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A campaign as typed on the Campaigns page. Spend arrives in rupees as
 * typed and leaves in paise; a blank code is made from the name.
 */
class CampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageLeads();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'spend' => IndianInput::rupees($this->input('spend')) ?? 0,
            'code' => $this->filled('code') ? strtolower(trim((string) $this->input('code'))) : null,
            'project_id' => $this->filled('project_id') ? $this->input('project_id') : null,
            'ad_platform' => $this->filled('ad_platform') ? $this->input('ad_platform') : null,
            'ad_campaign_id' => $this->filled('ad_platform') && $this->filled('ad_campaign_id') ? preg_replace('/\s+/', '', (string) $this->input('ad_campaign_id')) : null,
            'is_active' => $this->boolean('is_active', true),
            // Stored in +91 form, as Exotel reports the number dialled. Kept as typed when it is not a number, so it fails.
            'phone_number' => $this->filled('phone_number')
                ? (Phone::e164((string) $this->input('phone_number')) ?? (string) $this->input('phone_number'))
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $campaign = $this->route('campaign');

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'nullable', 'string', 'min:2', 'max:40', 'regex:/^[a-z0-9][a-z0-9-]*$/',
                Rule::unique('campaigns', 'code')->where('company_id', $user->company_id)
                    ->ignore($campaign instanceof Campaign ? $campaign->id : null),
            ],
            'source' => ['required', Rule::enum(LeadSource::class)],
            'project_id' => ProjectField::rules($user),
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'spend' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'ad_platform' => ['nullable', Rule::enum(AdPlatform::class)],
            'ad_campaign_id' => [
                'nullable', 'required_with:ad_platform', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('campaigns', 'ad_campaign_id')->where('company_id', $user->company_id)->where('ad_platform', $this->input('ad_platform'))
                    ->ignore($campaign instanceof Campaign ? $campaign->id : null),
            ],
            'phone_number' => [
                'nullable', 'string', 'regex:/^\+\d{10,15}$/',
                Rule::unique('campaigns', 'phone_number')->where('company_id', $user->company_id)
                    ->ignore($campaign instanceof Campaign ? $campaign->id : null),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Use lower-case letters, numbers and hyphens, like diwali-facebook.',
            'code.unique' => 'Another campaign already uses this code.',
            'ends_on.after_or_equal' => 'The end date must be on or after the start date.',
            'project_id.exists' => ProjectField::MESSAGE,
            'phone_number.regex' => 'Enter the ExoPhone number, such as 080 4718 2345.',
            'ad_campaign_id.required_with' => 'Copy the campaign ID from the ad platform, so its leads find this campaign.',
            'ad_campaign_id.regex' => 'Use the ID as the ad platform shows it, such as 21034567890.',
            'ad_campaign_id.unique' => 'Another campaign already uses this ID.',
            'phone_number.unique' => 'Another campaign already uses this number. Each campaign needs its own.',
        ];
    }

    /**
     * @return array<string, mixed> spend in paise
     */
    public function campaignData(): array
    {
        $data = $this->validated();
        $data['spend'] = (int) $data['spend'] * 100;
        $campaign = $this->route('campaign');

        // Spend that comes in day by day from the ad platform is not typed over.
        if ($campaign instanceof Campaign && $campaign->spend_synced_at !== null) {
            unset($data['spend']);
        }

        return $data;
    }
}
