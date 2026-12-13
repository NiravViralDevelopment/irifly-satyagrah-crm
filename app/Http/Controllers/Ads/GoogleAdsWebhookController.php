<?php

namespace App\Http\Controllers\Ads;

use App\Actions\Ads\RecordAdLead;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Models\AdConnection;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Google Ads lead form webhook. Google posts each lead form as JSON with the
 * key from Settings, Ad leads, which identifies the group. A test lead from
 * Google's "Send test data" button is noted, not saved as a lead. No
 * sign-in; any error other than a bad key still answers 200 so Google does
 * not resend a lead the CRM cannot use.
 */
class GoogleAdsWebhookController extends Controller
{
    /** Google's standard lead form fields the CRM reads; any other answer goes on the timeline. */
    private const NAME = ['FULL_NAME'];

    private const PHONE = ['PHONE_NUMBER', 'WORK_PHONE'];

    private const EMAIL = ['EMAIL', 'WORK_EMAIL'];

    public function __invoke(Request $request, RecordAdLead $record): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->json()->all();
        $connection = AdConnection::forKey((string) ($payload['google_key'] ?? ''));

        if ($connection === null) {
            return response()->json(['error' => 'Unknown key. Copy the key from Settings, Ad leads in the CRM.'], 403);
        }

        $company = Company::query()->find($connection->company_id);

        if (! $connection->enabled || $company === null || ! $company->subscription()->allowsAccess() || ! $company->hasModule(Module::Leads)) {
            return response()->json(['error' => 'Google Ads leads are switched off for this group.'], 403);
        }

        if (filter_var($payload['is_test'] ?? false, FILTER_VALIDATE_BOOL)) {
            $connection->forceFill(['last_test_at' => now()])->save();

            return response()->json([]);
        }

        $leadId = trim((string) ($payload['lead_id'] ?? ''));

        if ($leadId === '') {
            return response()->json(['error' => 'No lead_id.'], 422);
        }

        $record->handle($connection, ['external_id' => $leadId, ...self::fields($payload)]);

        return response()->json([]);
    }

    /**
     * Name, mobile, email, city and the other answers from user_column_data.
     *
     * @param  array<string, mixed>  $payload
     * @return array{name: string|null, mobile: string|null, email: string|null, city: string|null, ad_campaign_id: string|null, form_name: string|null, answers: array<string, string>}
     */
    public static function fields(array $payload): array
    {
        $by = [];
        $answers = [];

        foreach ((array) ($payload['user_column_data'] ?? []) as $column) {
            if (! is_array($column)) {
                continue;
            }

            $id = strtoupper(trim((string) ($column['column_id'] ?? '')));
            $value = trim((string) ($column['string_value'] ?? ''));
            $label = trim((string) ($column['column_name'] ?? '')) ?: ucfirst(strtolower(str_replace('_', ' ', $id)));

            if ($value === '') {
                continue;
            }

            if (in_array($id, [...self::NAME, 'FIRST_NAME', 'LAST_NAME', ...self::PHONE, ...self::EMAIL, 'CITY'], true)) {
                $by[$id] ??= $value;
            } elseif ($label !== '') {
                $answers[mb_substr($label, 0, 120)] = mb_substr($value, 0, 500);
            }
        }

        $pick = fn (array $ids): ?string => collect($ids)->map(fn (string $id): ?string => $by[$id] ?? null)->filter()->first();
        $name = $pick(self::NAME) ?? (trim(($by['FIRST_NAME'] ?? '').' '.($by['LAST_NAME'] ?? '')) ?: null);
        $campaignId = $payload['campaign_id'] ?? null;
        $formId = $payload['form_id'] ?? null;

        return [
            'name' => $name,
            'mobile' => $pick(self::PHONE),
            'email' => $pick(self::EMAIL),
            'city' => $by['CITY'] ?? null,
            'ad_campaign_id' => is_scalar($campaignId) && (string) $campaignId !== '' ? (string) $campaignId : null,
            'form_name' => is_scalar($formId) && (string) $formId !== '' ? 'Form '.$formId : null,
            'answers' => array_slice($answers, 0, 20, true),
        ];
    }
}
