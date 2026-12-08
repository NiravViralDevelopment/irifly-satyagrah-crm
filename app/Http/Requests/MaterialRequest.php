<?php

namespace App\Http\Requests;

use App\Enums\MaterialCategory;
use App\Enums\MaterialUnit;
use App\Models\Material;
use App\Models\User;
use App\Support\IndianInput;
use App\Support\Quantity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A material in the group's catalogue. The rate comes in as rupees and is kept
 * in paise; the reorder level comes in as units and is kept in thousandths.
 */
class MaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'rate' => IndianInput::rupees($this->input('rate')) ?? 0,
            'reorder_level' => Quantity::parse($this->input('reorder_level')) ?? 0,
            'code' => $this->filled('code') ? trim((string) $this->input('code')) : null,
            'hsn' => $this->filled('hsn') ? trim((string) $this->input('hsn')) : null,
            'notes' => $this->filled('notes') ? $this->input('notes') : null,
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $material = $this->route('material');

        return [
            'name' => [
                'required', 'string', 'max:160',
                Rule::unique('materials', 'name')
                    ->where(fn ($q) => $q->where('company_id', $user->company_id)->whereNull('deleted_at'))
                    ->ignore($material instanceof Material ? $material->id : null),
            ],
            'code' => ['nullable', 'string', 'max:40'],
            'unit' => ['required', Rule::enum(MaterialUnit::class)],
            'category' => ['required', Rule::enum(MaterialCategory::class)],
            'hsn' => ['nullable', 'string', 'max:16'],
            'rate' => ['required', 'integer', 'min:0', 'max:99999999'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:'.Quantity::MAX],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'This material is already in the catalogue.',
            'rate.integer' => 'Enter the rate in rupees, such as 410.',
            'reorder_level.integer' => 'Enter the reorder level as a number of units, such as 50.',
        ];
    }

    /**
     * Validated data with the rate in paise.
     *
     * @return array<string, mixed>
     */
    public function materialData(): array
    {
        $data = $this->validated();
        $data['rate'] = (int) $data['rate'] * 100;

        return $data;
    }
}
