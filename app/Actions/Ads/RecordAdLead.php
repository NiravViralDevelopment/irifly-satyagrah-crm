<?php

namespace App\Actions\Ads;

use App\Actions\Leads\AutoAssignLead;
use App\Actions\Leads\SaveLead;
use App\Enums\ActivityType;
use App\Enums\AdPlatform;
use App\Models\AdConnection;
use App\Models\AdLead;
use App\Models\Campaign;
use App\Models\Lead;
use App\Telephony\Phone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A lead form filled in on an ad. A new number becomes a lead tagged with
 * the campaign whose ad-platform ID matches, and goes to the group's
 * rotation; a number already in the CRM gets the enquiry on its timeline
 * instead. Each platform lead ID is recorded once, so a resend changes
 * nothing. Works without a signed-in user.
 */
final class RecordAdLead
{
    public function __construct(private SaveLead $save, private AutoAssignLead $autoAssign) {}

    /**
     * @param  array{external_id: string, name?: string|null, mobile?: string|null, email?: string|null, city?: string|null, ad_campaign_id?: string|null, form_name?: string|null, answers?: array<string, string>, demo?: bool}  $data
     */
    public function handle(AdConnection $connection, array $data): AdLead
    {
        $companyId = $connection->company_id;
        $platform = $connection->platform;

        $already = AdLead::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('platform', $platform->value)
            ->where('external_id', $data['external_id'])
            ->first();

        if ($already !== null) {
            return $already;
        }

        $campaign = Campaign::forAd($companyId, $platform, $data['ad_campaign_id'] ?? null);
        $mobile = Phone::e164($data['mobile'] ?? null);
        $name = trim((string) ($data['name'] ?? '')) ?: 'Ad enquiry';
        $answers = array_filter($data['answers'] ?? [], fn ($v): bool => trim((string) $v) !== '');
        $demo = (bool) ($data['demo'] ?? false);

        $entry = new AdLead;
        $entry->forceFill([
            'company_id' => $companyId,
            'platform' => $platform,
            'external_id' => mb_substr($data['external_id'], 0, 191),
            'campaign_id' => $campaign?->id,
            'name' => mb_substr($name, 0, 150),
            'mobile' => $mobile ?? (isset($data['mobile']) ? mb_substr((string) $data['mobile'], 0, 20) : null),
            'form_name' => isset($data['form_name']) ? mb_substr($data['form_name'], 0, 150) : null,
            'ad_campaign_id' => $data['ad_campaign_id'] ?? null,
            'answers' => $answers ?: null,
            'is_demo' => $demo,
            'received_at' => now(),
        ]);

        // Leads are kept in +91 form; a lead form without an Indian mobile cannot be called back.
        if ($mobile === null || ! preg_match('/^\+91[6-9]\d{9}$/', $mobile)) {
            $entry->outcome = AdLead::SKIPPED;
            $entry->save();

            return $entry;
        }

        try {
            return $this->record($connection, $entry, $campaign, $platform, $mobile, $name, $data, $answers, $demo);
        } catch (UniqueConstraintViolationException) {
            // The same lead arrived twice at once; the other request recorded it.
            return AdLead::query()->withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('platform', $platform->value)
                ->where('external_id', $entry->external_id)
                ->firstOrFail();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $answers
     */
    private function record(AdConnection $connection, AdLead $entry, ?Campaign $campaign, AdPlatform $platform, string $mobile, string $name, array $data, array $answers, bool $demo): AdLead
    {
        return DB::transaction(function () use ($connection, $entry, $campaign, $platform, $mobile, $name, $data, $answers, $demo): AdLead {
            $body = $answers === [] ? null : implode("\n", array_map(
                fn (string $q, string $a): string => "{$q}: {$a}",
                array_keys($answers),
                array_values($answers),
            ));
            $meta = array_filter([
                'platform' => $platform->value,
                'campaign' => $campaign?->name,
                'form' => $data['form_name'] ?? null,
                'demo' => $demo ?: null,
            ]);
            $email = isset($data['email']) && filter_var($data['email'], FILTER_VALIDATE_EMAIL) ? strtolower(trim($data['email'])) : null;

            $existing = Lead::query()->withoutGlobalScopes()
                ->where('company_id', $connection->company_id)
                ->where('mobile', $mobile)
                ->whereNull('deleted_at')
                ->first();

            if ($existing !== null) {
                $existing->log(ActivityType::AdLead, null, $body, $meta + ['repeat' => true]);
                $existing->campaign_id ??= $campaign?->id;
                $existing->email ??= $email;
                $existing->save();

                if ($existing->assigned_to === null) {
                    $this->autoAssign->handle($existing);
                }

                $entry->outcome = AdLead::REPEAT;
                $entry->lead_id = $existing->id;
            } else {
                $lead = $this->save->createFor($connection->company_id, [
                    'name' => mb_substr($name, 0, 150),
                    'mobile' => $mobile,
                    'email' => $email,
                    'project_id' => $campaign?->project_id,
                    'preferred_location' => isset($data['city']) ? mb_substr(trim($data['city']), 0, 150) ?: null : null,
                    'source' => ($campaign->source ?? $platform->defaultSource())->value,
                    'campaign_id' => $campaign?->id,
                    'utm' => ['utm_source' => $platform === AdPlatform::GoogleAds ? 'google' : 'facebook', 'utm_medium' => 'lead_form'],
                ], null, ActivityType::AdLead, $body, $meta);

                $entry->outcome = AdLead::CREATED;
                $entry->lead_id = $lead->id;
            }

            $entry->save();
            $connection->forceFill(['last_lead_at' => now()])->save();

            return $entry;
        });
    }
}
