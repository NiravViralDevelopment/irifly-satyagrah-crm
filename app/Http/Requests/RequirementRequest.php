<?php

namespace App\Http\Requests;

use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Enums\RequirementStatus;
use App\Enums\RequirementTimeline;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A customer's requirement. Money arrives in rupees as typed ("1,20,00,000") and
 * leaves in paise; area is in square feet.
 */
class RequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('customer'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalise($this->all()));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalise(array $input): array
    {
        $blankToNull = fn (string $key) => isset($input[$key]) && $input[$key] !== '' ? $input[$key] : null;

        return [
            'budget_from' => IndianInput::rupees($input['budget_from'] ?? null),
            'budget_to' => IndianInput::rupees($input['budget_to'] ?? null),
            'area_from' => IndianInput::rupees($input['area_from'] ?? null),
            'area_to' => IndianInput::rupees($input['area_to'] ?? null),
            'property_category' => $blankToNull('property_category'),
            'property_type' => $blankToNull('property_type'),
            'bedrooms' => $blankToNull('bedrooms'),
            'timeline' => $blankToNull('timeline'),
            'loan_required' => match ($input['loan_required'] ?? null) {
                '1', 1, true, 'yes' => true,
                '0', 0, false, 'no' => false,
                default => null,
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::rulesFor($this->input('budget_from'), $this->input('area_from'));
    }

    /**
     * Shared with the customer form (first requirement) and imports.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(mixed $budgetFrom, mixed $areaFrom, string $prefix = ''): array
    {
        return [
            $prefix.'intent' => ['required', Rule::enum(RequirementIntent::class)],
            $prefix.'property_category' => ['nullable', Rule::enum(PropertyCategory::class)],
            $prefix.'property_type' => ['nullable', Rule::enum(PropertyType::class)],
            $prefix.'bedrooms' => ['nullable', 'integer', 'min:1', 'max:20'],
            $prefix.'budget_from' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            $prefix.'budget_to' => array_filter(['nullable', 'integer', 'min:0', 'max:100000000000', is_int($budgetFrom) ? 'gte:'.$prefix.'budget_from' : null]),
            $prefix.'area_from' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            $prefix.'area_to' => array_filter(['nullable', 'integer', 'min:1', 'max:10000000', is_int($areaFrom) ? 'gte:'.$prefix.'area_from' : null]),
            $prefix.'locations' => ['nullable', 'string', 'max:255'],
            $prefix.'timeline' => ['nullable', Rule::enum(RequirementTimeline::class)],
            $prefix.'loan_required' => ['nullable', 'boolean'],
            $prefix.'notes' => ['nullable', 'string', 'max:2000'],
            $prefix.'status' => ['sometimes', Rule::enum(RequirementStatus::class)],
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
    public static function messagesFor(string $prefix = ''): array
    {
        return [
            $prefix.'budget_to.gte' => 'The upper amount must be the same as or more than the lower amount.',
            $prefix.'area_to.gte' => 'The larger area must be the same as or more than the smaller area.',
            $prefix.'intent.required' => 'Choose what the customer wants to do.',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function toStorage(array $data): array
    {
        foreach (['budget_from', 'budget_to'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $data[$key] = (int) $data[$key] * 100;
            }
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function requirementData(): array
    {
        return self::toStorage($this->validated());
    }
}
