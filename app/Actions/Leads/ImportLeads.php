<?php

namespace App\Actions\Leads;

use App\Enums\ActivityType;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PropertyCategory;
use App\Models\Campaign;
use App\Models\User;
use App\Support\CurrentProject;
use App\Support\IndianInput;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use SplFileObject;

/**
 * Reads a CSV of leads (the template from LeadCsvController::COLUMNS), skips
 * rows that fail validation or repeat a mobile number, and creates the rest.
 */
final class ImportLeads
{
    public const MAX_ROWS = 5000;

    public function __construct(private SaveLead $save) {}

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function handle(string $path, User $by): array
    {
        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);

        $header = null;
        $imported = 0;
        $skipped = 0;
        $errors = [];
        $seen = [];
        $line = 0;
        $timezone = $by->company->timezone ?? 'Asia/Kolkata';
        $team = User::query()->teammatesOf($by)->get()->keyBy(fn (User $u): string => strtolower($u->email));
        $campaigns = [];
        foreach (Campaign::query()->where('company_id', $by->company_id)->get(['id', 'name', 'code', 'source']) as $c) {
            $campaigns[mb_strtolower($c->name)] = $c;
            $campaigns[$c->code] = $c;
        }

        foreach ($file as $row) {
            $line++;

            if (! is_array($row) || $row === [null]) {
                continue;
            }

            if ($header === null) {
                $header = array_map(fn ($h): string => self::key((string) $h), $row);

                if (! in_array('name', $header, true) || ! in_array('mobile', $header, true)) {
                    return ['imported' => 0, 'skipped' => 0, 'errors' => ['The first row must hold column names, including name and mobile. Download the template to see the format.']];
                }

                continue;
            }

            if ($imported + $skipped >= self::MAX_ROWS) {
                $errors[] = 'Stopped after '.self::MAX_ROWS.' rows. Split the file and import the rest separately.';
                break;
            }

            $values = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
            $values = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $values);

            $data = [
                'name' => $values['name'] ?? null,
                'mobile' => IndianInput::mobileDigits($values['mobile'] ?? null),
                'email' => ($values['email'] ?? '') !== '' ? strtolower((string) $values['email']) : null,
                'interested_property' => ($values['interested_property'] ?? '') ?: null,
                'budget_from' => IndianInput::rupees($values['budget_from'] ?? null),
                'budget_to' => IndianInput::rupees($values['budget_to'] ?? null),
                'preferred_location' => ($values['preferred_location'] ?? '') ?: null,
                'property_category' => PropertyCategory::fromLoose($values['property_category'] ?? null)->value ?? (($values['property_category'] ?? '') ?: null),
                'source' => LeadSource::fromLoose($values['source'] ?? null)->value ?? LeadSource::Other->value,
                'status' => LeadStatus::fromLoose($values['status'] ?? null)->value ?? LeadStatus::New->value,
                'notes' => ($values['notes'] ?? '') ?: null,
                'next_follow_up_at' => ($values['next_follow_up'] ?? '') !== ''
                    ? IndianInput::localDateTime((string) $values['next_follow_up'], $timezone)
                    : null,
                'assigned_to' => null,
            ];

            $campaignName = mb_strtolower((string) ($values['campaign'] ?? ''));

            if ($campaignName !== '') {
                $campaign = $campaigns[$campaignName] ?? null;
                $data['campaign_id'] = $campaign?->id;

                if ($campaign === null) {
                    $errors[] = "Row {$line}: no campaign called {$values['campaign']}, so the lead was added without one.";
                } elseif (($values['source'] ?? '') === '') {
                    $data['source'] = $campaign->source->value;
                }
            }

            $assignedEmail = strtolower((string) ($values['assigned_to_email'] ?? ''));

            if ($assignedEmail !== '') {
                $data['assigned_to'] = $team->get($assignedEmail)?->id;

                if ($data['assigned_to'] === null) {
                    $errors[] = "Row {$line}: {$assignedEmail} is not an active member of your team, so the lead was left unassigned.";
                }
            }

            $check = $data + ['mobile_e164' => '+91'.$data['mobile']];

            $validator = Validator::make($check, [
                'name' => ['required', 'string', 'max:150'],
                'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
                'mobile_e164' => [
                    Rule::unique('leads', 'mobile')->where('company_id', $by->company_id)->whereNull('deleted_at'),
                ],
                'email' => ['nullable', 'email:rfc', 'max:255'],
                'interested_property' => ['nullable', 'string', 'max:255'],
                'budget_from' => ['nullable', 'integer', 'min:0'],
                'budget_to' => array_filter(['nullable', 'integer', 'min:0', is_int($data['budget_from']) ? 'gte:budget_from' : null]),
                'preferred_location' => ['nullable', 'string', 'max:150'],
                'property_category' => ['nullable', Rule::enum(PropertyCategory::class)],
                'next_follow_up_at' => ['nullable', 'date'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ], [
                'mobile.regex' => 'mobile number must have 10 digits',
                'mobile_e164.unique' => 'a lead with this mobile number already exists',
                'mobile.required' => 'mobile number is missing',
                'name.required' => 'name is missing',
                'budget_to.gte' => 'budget to is less than budget from',
            ]);

            if ($validator->fails()) {
                $skipped++;
                $errors[] = "Row {$line}: ".$validator->errors()->first().'.';

                continue;
            }

            if (isset($seen[$data['mobile']])) {
                $skipped++;
                $errors[] = "Row {$line}: same mobile number as row {$seen[$data['mobile']]}.";

                continue;
            }

            $seen[$data['mobile']] = $line;
            $data['mobile'] = '+91'.$data['mobile'];
            $data['budget_from'] = $data['budget_from'] === null ? null : (int) $data['budget_from'] * 100;
            $data['budget_to'] = $data['budget_to'] === null ? null : (int) $data['budget_to'] * 100;

            // Rows imported while a project is chosen in the switcher join that project.
            $data['project_id'] = CurrentProject::id();
            $this->save->create($data, $by, ActivityType::Imported);
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => array_slice($errors, 0, 50)];
    }

    /** "Assigned To Email" -> "assigned_to_email" */
    private static function key(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($header))), '_');
    }
}
