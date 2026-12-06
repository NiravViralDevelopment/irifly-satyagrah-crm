<?php

namespace App\Actions\Customers;

use App\Enums\CustomerActivityType;
use App\Enums\CustomerType;
use App\Enums\LeadSource;
use App\Enums\PreferredContact;
use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Enums\RequirementTimeline;
use App\Http\Requests\RequirementRequest;
use App\Models\User;
use App\Support\IndianInput;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use SplFileObject;
use Throwable;

/**
 * Reads a CSV of customers (CustomerCsvController::COLUMNS). Requirement columns
 * are optional; when any is filled, the row also gets a first requirement.
 */
final class ImportCustomers
{
    public const MAX_ROWS = 5000;

    private const REQUIREMENT_COLUMNS = ['intent', 'property_category', 'property_type', 'bedrooms', 'budget_from', 'budget_to', 'locations', 'timeline'];

    public function __construct(private SaveCustomer $save) {}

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
        $team = User::query()->teammatesOf($by)->get()->keyBy(fn (User $u): string => strtolower($u->email));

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

            $v = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
            $v = array_map(fn ($x) => is_string($x) ? trim($x) : $x, $v);
            $text = fn (string $k): ?string => ($v[$k] ?? '') !== '' ? (string) $v[$k] : null;

            $type = CustomerType::fromLoose($text('type')) ?? CustomerType::Buyer;
            $alternate = IndianInput::mobileDigits($text('alternate_mobile'));

            $data = [
                'type' => $type->value,
                'name' => $text('name'),
                'mobile' => IndianInput::mobileDigits($text('mobile')),
                'alternate_mobile' => $alternate,
                'email' => $text('email') !== null ? strtolower((string) $text('email')) : null,
                'preferred_contact' => (PreferredContact::fromLoose($text('preferred_contact')) ?? PreferredContact::Call)->value,
                'address' => $text('address'),
                'city' => $text('city'),
                'pincode' => $text('pincode') !== null ? preg_replace('/\s+/', '', (string) $text('pincode')) : null,
                'occupation' => $text('occupation'),
                'organisation' => $text('organisation'),
                'date_of_birth' => self::date($text('date_of_birth')),
                'source' => (LeadSource::fromLoose($text('source')) ?? LeadSource::Other)->value,
                'notes' => $text('notes'),
                'assigned_to' => null,
            ];

            $assignedEmail = strtolower((string) $text('assigned_to_email'));

            if ($assignedEmail !== '') {
                $data['assigned_to'] = $team->get($assignedEmail)?->id;

                if ($data['assigned_to'] === null) {
                    $errors[] = "Row {$line}: {$assignedEmail} is not an active member of your team, so the customer was left unassigned.";
                }
            }

            $hasRequirement = collect(self::REQUIREMENT_COLUMNS)->contains(fn (string $k): bool => $text($k) !== null);
            $requirement = null;

            if ($hasRequirement) {
                $requirement = [
                    'intent' => (RequirementIntent::fromLoose($text('intent')) ?? $type->defaultIntent())->value,
                    'property_category' => PropertyCategory::fromLoose($text('property_category'))?->value ?? $text('property_category'),
                    'property_type' => PropertyType::fromLoose($text('property_type'))?->value ?? $text('property_type'),
                    'bedrooms' => ((int) preg_replace('/\D/', '', (string) $text('bedrooms'))) ?: null,
                    'budget_from' => IndianInput::rupees($text('budget_from')),
                    'budget_to' => IndianInput::rupees($text('budget_to')),
                    'locations' => $text('locations'),
                    'timeline' => RequirementTimeline::fromLoose($text('timeline'))?->value ?? $text('timeline'),
                ];
            }

            $check = $data + ['mobile_e164' => '+91'.$data['mobile'], 'requirement' => $requirement];

            $rules = [
                'name' => ['required', 'string', 'max:150'],
                'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
                'mobile_e164' => [Rule::unique('customers', 'mobile')->where('company_id', $by->company_id)->whereNull('deleted_at')],
                'alternate_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
                'email' => ['nullable', 'email:rfc', 'max:255'],
                'address' => ['nullable', 'string', 'max:255'],
                'city' => ['nullable', 'string', 'max:100'],
                'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
                'occupation' => ['nullable', 'string', 'max:120'],
                'organisation' => ['nullable', 'string', 'max:150'],
                'date_of_birth' => ['nullable', 'date', 'before:today'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ];

            if ($requirement !== null) {
                $rules += RequirementRequest::rulesFor($requirement['budget_from'], null, 'requirement.');
            }

            $validator = Validator::make($check, $rules, [
                'mobile.regex' => 'mobile number must have 10 digits',
                'mobile.required' => 'mobile number is missing',
                'mobile_e164.unique' => 'a customer with this mobile number already exists',
                'alternate_mobile.regex' => 'alternate mobile must have 10 digits',
                'name.required' => 'name is missing',
                'pincode.regex' => 'PIN code must have 6 digits',
                'date_of_birth.date' => 'date of birth should look like 25/08/1985',
                'requirement.budget_to.gte' => 'budget to is less than budget from',
                'requirement.property_type.enum' => 'property type is not one of the listed types',
                'requirement.property_category.enum' => 'property category is not one of the listed categories',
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
            $data['alternate_mobile'] = $alternate ? '+91'.$alternate : null;

            $this->save->create(
                $data,
                $by,
                CustomerActivityType::Imported,
                $requirement !== null ? RequirementRequest::toStorage($requirement) : null,
            );
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => array_slice($errors, 0, 50)];
    }

    /** "25/08/1985", "25-08-1985" or "1985-08-25" -> "1985-08-25". Unreadable input is returned for validation to report. */
    private static function date(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                continue;
            }

            if ($date !== null && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return $value;
    }

    /** "Assigned To Email" -> "assigned_to_email" */
    private static function key(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($header))), '_');
    }
}
