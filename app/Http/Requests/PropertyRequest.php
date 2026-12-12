<?php

namespace App\Http\Requests;

use App\Enums\AreaUnit;
use App\Enums\Facing;
use App\Enums\Furnishing;
use App\Enums\ListingType;
use App\Enums\Possession;
use App\Enums\PropertyCategory;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Models\Property;
use App\Models\User;
use App\Support\IndianInput;
use App\Support\ProjectField;
use App\Support\UnitNumbers;
use Illuminate\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for adding and editing a listing. Money arrives in rupees as typed
 * ("1,20,00,000") and leaves in paise.
 */
class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $property instanceof Property
            ? $this->user()->can('update', $property)
            : $this->user()->can('create', Property::class);
    }

    protected function prepareForValidation(): void
    {
        $blank = fn (string $key) => $this->filled($key) ? $this->input($key) : null;

        $this->merge([
            'name' => trim((string) $this->input('name')),
            // Only when the form sends it, so a form without the field never clears a unit's number.
            ...($this->has('unit_number') ? ['unit_number' => $this->filled('unit_number') ? trim((string) $this->input('unit_number')) : null] : []),
            'price' => IndianInput::rupees($this->input('price')),
            'deposit' => IndianInput::rupees($this->input('deposit')),
            'price_negotiable' => $this->boolean('price_negotiable'),
            'area' => $this->filled('area') ? str_replace(',', '', (string) $this->input('area')) : null,
            'area_unit' => $blank('area_unit') ?? AreaUnit::SqFt->value,
            'pincode' => $this->filled('pincode') ? preg_replace('/\s+/', '', (string) $this->input('pincode')) : null,
            'rera_number' => $this->filled('rera_number') ? strtoupper(trim((string) $this->input('rera_number'))) : null,
            ...collect([
                'bedrooms', 'bathrooms', 'parking', 'floor', 'total_floors', 'furnishing', 'facing', 'possession',
                'available_from', 'owner_customer_id', 'assigned_to',
            ])->mapWithKeys(fn (string $k): array => [$k => $blank($k)])->all(),
            ...ProjectField::prepare($this, ! $this->route('property') instanceof Property),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            ...self::rulesFor((int) $user->company_id, $this->route('property') instanceof Property, $this->input('floor')),
            'project_id' => ProjectField::rules($user),
        ];
    }

    /**
     * Two units in one project cannot share a number.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $number = $this->input('unit_number');
                $property = $this->route('property');
                $projectId = $this->filled('project_id')
                    ? (int) $this->input('project_id')
                    : ($property instanceof Property && ! $this->has('project_id') ? $property->project_id : null);

                if (filled($number) && ! $validator->errors()->has('unit_number')
                    && UnitNumbers::taken($projectId, (string) $number, $property instanceof Property ? $property->id : null)) {
                    $validator->errors()->add('unit_number', "Unit {$number} is already in this project.");
                }
            },
        ];
    }

    /**
     * Shared with the CSV import.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(int $companyId, bool $updating, mixed $floor): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'unit_number' => ['nullable', 'string', 'max:30'],
            'listing_type' => ['required', Rule::enum(ListingType::class)],
            'property_category' => ['required', Rule::enum(PropertyCategory::class)],
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'status' => $updating ? ['prohibited'] : ['nullable', Rule::enum(PropertyStatus::class)->only([PropertyStatus::Available, PropertyStatus::Withdrawn])],
            'price' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'price_negotiable' => ['boolean'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'area' => ['nullable', 'numeric', 'min:0.01', 'max:99999999'],
            'area_unit' => ['required', Rule::enum(AreaUnit::class)],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'parking' => ['nullable', 'integer', 'min:0', 'max:50'],
            'floor' => ['nullable', 'integer', 'min:-5', 'max:200'],
            'total_floors' => array_filter(['nullable', 'integer', 'min:1', 'max:200', is_numeric($floor) ? 'gte:floor' : null]),
            'furnishing' => ['nullable', Rule::enum(Furnishing::class)],
            'facing' => ['nullable', Rule::enum(Facing::class)],
            'possession' => ['nullable', Rule::enum(Possession::class)],
            'available_from' => ['nullable', 'date'],
            'rera_number' => ['nullable', 'string', 'max:60', 'regex:/^[A-Z0-9\/\-]+$/'],
            'project_name' => ['nullable', 'string', 'max:150'],
            'locality' => ['required', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
            'description' => ['nullable', 'string', 'max:10000'],
            'owner_customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_id', $companyId)->whereNull('deleted_at'),
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $companyId)->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::messagesFor();
    }

    /**
     * @return array<string, string>
     */
    public static function messagesFor(): array
    {
        return [
            'project_id.exists' => ProjectField::MESSAGE,
            'price.required' => 'Enter the price, or the monthly rent for rentals.',
            'price.min' => 'Enter the price, or the monthly rent for rentals.',
            'total_floors.gte' => 'Total floors must be at least the floor the property is on.',
            'rera_number.regex' => 'Use only letters, numbers, slashes and hyphens, as printed on the RERA certificate.',
            'pincode.regex' => 'Enter a 6-digit PIN code.',
            'owner_customer_id.exists' => 'Choose one of your customers as the owner.',
            'assigned_to.exists' => 'Choose an active member of your team.',
        ];
    }

    /**
     * Validated data ready to save: money in paise.
     *
     * @return array<string, mixed>
     */
    public function propertyData(): array
    {
        $data = $this->validated();

        foreach (['price', 'deposit'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = (int) $data[$key] * 100;
            }
        }

        if (! $this->user()->canManageLeads()) {
            unset($data['assigned_to']);
        }

        return $data;
    }
}
