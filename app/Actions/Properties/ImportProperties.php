<?php

namespace App\Actions\Properties;

use App\Enums\AreaUnit;
use App\Enums\Facing;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\Possession;
use App\Enums\PropertyActivityType;
use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Http\Requests\PropertyRequest;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use App\Support\IndianInput;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use SplFileObject;
use Throwable;
use App\Support\CurrentProject;

/**
 * Reads a CSV of listings (PropertyCsvController::COLUMNS). Photos are added on
 * each listing's page afterwards. A row with the same name and locality as an
 * existing listing is skipped.
 */
final class ImportProperties
{
    public const MAX_ROWS = 2000;

    public function __construct(private SaveProperty $save) {}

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

                foreach (['name', 'listing_type', 'property_type', 'price', 'locality'] as $required) {
                    if (! in_array($required, $header, true)) {
                        return ['imported' => 0, 'skipped' => 0, 'errors' => ["The first row must hold column names, including {$required}. Download the template to see the format."]];
                    }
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
            $int = fn (string $k): ?string => $text($k) === null ? null : (preg_replace('/[^\d\-]/', '', (string) $text($k)) ?: null);

            $type = PropertyType::fromLoose($text('property_type'));
            $listing = ListingType::fromLoose($text('listing_type'))
                ?? match (strtolower((string) $text('listing_type'))) {
                    'sale', 'for sale', 'sell' => ListingType::Sell,
                    'rent', 'for rent' => ListingType::Rent,
                    'lease', 'for lease' => ListingType::Lease,
                    default => null,
                };

            $ownerMobile = IndianInput::mobileDigits($text('owner_mobile'));
            $owner = $ownerMobile ? Customer::query()->where('company_id', $by->company_id)->where('mobile', '+91'.$ownerMobile)->first() : null;

            $data = [
                'name' => $text('name'),
                'listing_type' => $listing?->value ?? $text('listing_type'),
                'property_category' => PropertyCategory::fromLoose($text('property_category'))?->value
                    ?? $text('property_category')
                    ?? self::categoryFor($type, $listing),
                'property_type' => $type?->value ?? $text('property_type'),
                'status' => PropertyStatus::fromLoose($text('status'))?->value ?? PropertyStatus::Available->value,
                'price' => IndianInput::rupees($text('price')),
                'price_negotiable' => in_array(strtolower((string) $text('price_negotiable')), ['yes', 'y', '1', 'true'], true),
                'deposit' => IndianInput::rupees($text('deposit')),
                'area' => $text('area') !== null ? str_replace(',', '', (string) $text('area')) : null,
                'area_unit' => (AreaUnit::fromLoose($text('area_unit')) ?? AreaUnit::SqFt)->value,
                'bedrooms' => $int('bedrooms'),
                'bathrooms' => $int('bathrooms'),
                'furnishing' => Furnishing::fromLoose($text('furnishing'))?->value ?? $text('furnishing'),
                'parking' => $int('parking'),
                'floor' => $int('floor'),
                'total_floors' => $int('total_floors'),
                'facing' => Facing::fromLoose($text('facing'))?->value ?? $text('facing'),
                'possession' => Possession::fromLoose($text('possession'))?->value ?? $text('possession'),
                'available_from' => self::date($text('available_from')),
                'rera_number' => $text('rera_number') !== null ? strtoupper((string) $text('rera_number')) : null,
                'project_name' => $text('project_name'),
                'locality' => $text('locality'),
                'city' => $text('city'),
                'address' => $text('address'),
                'pincode' => $text('pincode') !== null ? preg_replace('/\s+/', '', (string) $text('pincode')) : null,
                'description' => $text('description'),
                'owner_customer_id' => $owner?->id,
                'assigned_to' => null,
            ];

            if ($ownerMobile && $owner === null) {
                $errors[] = "Row {$line}: no customer has the owner mobile {$ownerMobile}, so the owner was left blank.";
            }

            $assignedEmail = strtolower((string) $text('assigned_to_email'));

            if ($assignedEmail !== '') {
                $data['assigned_to'] = $team->get($assignedEmail)?->id;

                if ($data['assigned_to'] === null) {
                    $errors[] = "Row {$line}: {$assignedEmail} is not an active member of your team, so the listing was left unassigned.";
                }
            }

            $validator = Validator::make($data, PropertyRequest::rulesFor((int) $by->company_id, false, $data['floor']), [
                ...PropertyRequest::messagesFor(),
                'name.required' => 'name is missing',
                'locality.required' => 'locality is missing',
                'listing_type.required' => 'listing type is missing',
                'listing_type.enum' => 'listing type must be sale, rent or lease',
                'property_type.required' => 'property type is missing',
                'property_type.enum' => 'property type is not one of the listed types',
                'property_category.enum' => 'property category is not one of the listed categories',
                'price.required' => 'price is missing',
            ]);

            if ($validator->fails()) {
                $skipped++;
                $errors[] = "Row {$line}: ".rtrim(lcfirst($validator->errors()->first()), '.').'.';

                continue;
            }

            $key = mb_strtolower($data['name'].'|'.$data['locality']);
            $exists = isset($seen[$key]) || Property::query()
                ->where('company_id', $by->company_id)
                ->where('name', $data['name'])
                ->where('locality', $data['locality'])
                ->exists();

            if ($exists) {
                $skipped++;
                $errors[] = "Row {$line}: a listing named {$data['name']} in {$data['locality']} already exists.";

                continue;
            }

            $seen[$key] = true;
            $data['price'] = (int) $data['price'] * 100;
            $data['deposit'] = $data['deposit'] === null ? null : (int) $data['deposit'] * 100;

            // Rows imported while a project is chosen in the switcher join that project.
            $data['project_id'] ??= CurrentProject::id();
            $this->save->create($data, $by, PropertyActivityType::Imported);
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => array_slice($errors, 0, 50)];
    }

    /** A sensible category when the file leaves it out. */
    private static function categoryFor(?PropertyType $type, ?ListingType $listing): ?string
    {
        if ($type === null) {
            return null;
        }

        if ($listing !== null && $listing !== ListingType::Sell && $type->hasBedrooms()) {
            return PropertyCategory::Rental->value;
        }

        return match ($type) {
            PropertyType::OfficeSpace, PropertyType::Shop => PropertyCategory::Commercial->value,
            PropertyType::Warehouse, PropertyType::Factory => PropertyCategory::Industrial->value,
            PropertyType::ResidentialPlot, PropertyType::CommercialPlot => PropertyCategory::PlotLand->value,
            PropertyType::Penthouse => PropertyCategory::Luxury->value,
            default => PropertyCategory::Residential->value,
        };
    }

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

    private static function key(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($header))), '_');
    }
}
