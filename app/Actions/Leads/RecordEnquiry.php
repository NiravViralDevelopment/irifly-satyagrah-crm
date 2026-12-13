<?php

namespace App\Actions\Leads;

use App\Enums\ActivityType;
use App\Enums\LeadSource;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\Lead;

/**
 * An enquiry from the public website form. A new number becomes a lead,
 * tagged with its campaign and UTM tags and handed to the group's rotation.
 * A number already in the CRM is not duplicated: the enquiry is noted on
 * that lead's timeline instead.
 */
final class RecordEnquiry
{
    public const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public function __construct(private SaveLead $save, private AutoAssignLead $autoAssign) {}

    /**
     * @param  array{name: string, mobile: string, email?: string|null, project_id?: int|null, message?: string|null}  $data  mobile as +91XXXXXXXXXX
     * @param  array<string, string>  $utm
     */
    public function handle(Company $company, array $data, ?Campaign $campaign, array $utm): Lead
    {
        $utm = array_filter(array_intersect_key($utm, array_flip(self::UTM_KEYS)), fn ($v): bool => $v !== '');
        $message = trim((string) ($data['message'] ?? '')) ?: null;
        $meta = array_filter([
            'campaign' => $campaign?->name,
            'utm_source' => $utm['utm_source'] ?? null,
        ]);

        $existing = Lead::query()->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('mobile', $data['mobile'])
            ->whereNull('deleted_at')
            ->first();

        if ($existing !== null) {
            $existing->log(ActivityType::WebEnquiry, null, $message, $meta + ['repeat' => true]);
            $existing->campaign_id ??= $campaign?->id;
            $existing->utm ??= $utm ?: null;
            $existing->email ??= $data['email'] ?? null;
            $existing->save();

            if ($existing->assigned_to === null) {
                $this->autoAssign->handle($existing);
            }

            return $existing;
        }

        return $this->save->createFor($company->id, [
            'name' => $data['name'],
            'mobile' => $data['mobile'],
            'email' => $data['email'] ?? null,
            'project_id' => $data['project_id'] ?? $campaign?->project_id,
            'source' => ($campaign->source ?? self::sourceFrom($utm['utm_source'] ?? null))->value,
            'campaign_id' => $campaign?->id,
            'utm' => $utm ?: null,
        ], null, ActivityType::WebEnquiry, $message, $meta);
    }

    /** utm_source=fb, ig, 99acres... as one of the lead sources. */
    public static function sourceFrom(?string $utmSource): LeadSource
    {
        $s = strtolower(trim((string) $utmSource));

        return match (true) {
            $s === '' => LeadSource::Website,
            str_contains($s, 'facebook') || in_array($s, ['fb', 'meta'], true) => LeadSource::Facebook,
            str_contains($s, 'instagram') || $s === 'ig' => LeadSource::Instagram,
            str_contains($s, 'google') || $s === 'adwords' => LeadSource::GoogleAds,
            str_contains($s, 'whatsapp') || $s === 'wa' => LeadSource::WhatsApp,
            str_contains($s, '99acres') || str_contains($s, 'magicbricks') || str_contains($s, 'housing') || str_contains($s, 'nobroker') || str_contains($s, 'squareyards') => LeadSource::PropertyPortal,
            str_contains($s, 'mail') || $s === 'newsletter' => LeadSource::Email,
            default => LeadSource::fromLoose($s) ?? LeadSource::Website,
        };
    }
}
