<?php

namespace App\Actions\Inquiries;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Enums\LeadSource;
use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Http\Requests\InquiryRequest;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use App\Support\IndianInput;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use SplFileObject;
use App\Support\CurrentProject;

/**
 * Reads a CSV of inquiries, such as an export from a property portal
 * (InquiryCsvController::COLUMNS). Each row goes through RecordInquiry, so it is
 * linked to the customer or lead with that mobile, or creates a new lead.
 * A row with the same mobile and time received as an existing inquiry is skipped.
 */
final class ImportInquiries
{
    public const MAX_ROWS = 2000;

    public function __construct(private RecordInquiry $record) {}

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
        $timezone = $by->company?->timezone ?? 'Asia/Kolkata';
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

            $listingRef = $text('listing_reference');
            $property = $listingRef ? Property::query()->where('company_id', $by->company_id)->where('reference', strtoupper($listingRef))->first() : null;

            if ($listingRef && $property === null) {
                $errors[] = "Row {$line}: no listing has the reference {$listingRef}, so the inquiry was saved without it.";
            }

            $data = [
                'name' => $text('name'),
                'mobile' => IndianInput::mobileDigits($text('mobile')),
                'email' => $text('email') !== null ? strtolower((string) $text('email')) : null,
                'channel' => (LeadSource::fromLoose($text('channel')) ?? LeadSource::PropertyPortal)->value,
                'received_at' => $text('received_at') !== null ? IndianInput::localDateTime((string) $text('received_at'), $timezone) : null,
                'message' => $text('message'),
                'property_id' => $property?->id,
                'intent' => RequirementIntent::fromLoose($text('intent'))?->value ?? $text('intent'),
                'property_category' => PropertyCategory::fromLoose($text('property_category'))?->value ?? $text('property_category'),
                'property_type' => PropertyType::fromLoose($text('property_type'))?->value ?? $text('property_type'),
                'bedrooms' => ((int) preg_replace('/\D/', '', (string) $text('bedrooms'))) ?: null,
                'budget_from' => IndianInput::rupees($text('budget_from')),
                'budget_to' => IndianInput::rupees($text('budget_to')),
                'locations' => $text('locations'),
                'status' => InquiryStatus::fromLoose($text('status'))?->value ?? InquiryStatus::New->value,
                'assigned_to' => null,
            ];

            $assignedEmail = strtolower((string) $text('assigned_to_email'));

            if ($assignedEmail !== '') {
                $data['assigned_to'] = $team->get($assignedEmail)?->id;

                if ($data['assigned_to'] === null) {
                    $errors[] = "Row {$line}: {$assignedEmail} is not an active member of your team, so the inquiry was left unassigned.";
                }
            }

            $validator = Validator::make($data, InquiryRequest::rulesFor((int) $by->company_id, false, $data['budget_from']), [
                ...InquiryRequest::messagesFor(),
                'name.required' => 'name is missing',
                'mobile.required' => 'mobile number is missing',
                'mobile.regex' => 'mobile number must have 10 digits',
                'received_at.date' => 'received at should look like 05/12/2026 14:30',
            ]);

            if ($validator->fails()) {
                $skipped++;
                $errors[] = "Row {$line}: ".rtrim(lcfirst($validator->errors()->first()), '.').'.';

                continue;
            }

            $data = InquiryRequest::toStorage($validator->validated(), $by);
            $data['assigned_to'] = $data['assigned_to'] ?? null;
            $receivedAt = isset($data['received_at']) ? Carbon::parse($data['received_at'])->startOfMinute() : null;
            $key = $data['mobile'].'|'.($receivedAt?->toIso8601String() ?? $line);

            $duplicate = isset($seen[$key]) || ($receivedAt !== null && Inquiry::query()
                ->where('company_id', $by->company_id)
                ->where('mobile', $data['mobile'])
                ->whereBetween('received_at', [$receivedAt, $receivedAt->copy()->endOfMinute()])
                ->exists());

            if ($duplicate) {
                $skipped++;
                $errors[] = "Row {$line}: this inquiry was already recorded.";

                continue;
            }

            $seen[$key] = true;
            // Rows imported while a project is chosen in the switcher join that project.
            $data['project_id'] ??= CurrentProject::id();
            $this->record->handle($data, $by, InquiryActivityType::Imported);
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => array_slice($errors, 0, 50)];
    }

    private static function key(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($header))), '_');
    }
}
