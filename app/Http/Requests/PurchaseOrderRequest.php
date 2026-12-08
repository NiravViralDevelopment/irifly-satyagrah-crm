<?php

namespace App\Http\Requests;

use App\Enums\PurchaseOrderStatus;
use App\Models\User;
use App\Support\IndianInput;
use App\Support\Quantity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An order placed with a vendor. Rates come in as rupees and are kept in
 * paise; quantities come in as units and are kept in thousandths.
 */
class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        /** @var array<int, array<string, mixed>> $items */
        $items = is_array($this->input('items')) ? $this->input('items') : [];

        $this->merge([
            'tax' => IndianInput::rupees($this->input('tax')) ?? 0,
            'other_charges' => IndianInput::rupees($this->input('other_charges')) ?? 0,
            'vendor_id' => $this->filled('vendor_id') ? $this->input('vendor_id') : null,
            'expected_on' => $this->filled('expected_on') ? $this->input('expected_on') : null,
            'delivery_to' => $this->filled('delivery_to') ? $this->input('delivery_to') : null,
            'terms' => $this->filled('terms') ? $this->input('terms') : null,
            'notes' => $this->filled('notes') ? $this->input('notes') : null,
            'items' => array_values(array_map(fn (array $item): array => [
                ...$item,
                'quantity' => Quantity::parse($item['quantity'] ?? null) ?? 0,
                'rate' => IndianInput::rupees($item['rate'] ?? null) ?? 0,
                'note' => ($item['note'] ?? '') !== '' ? $item['note'] : null,
            ], $items)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $inCompany = fn (string $table) => Rule::exists($table, 'id')->where('company_id', $user->company_id);

        return [
            'project_id' => ['required', 'integer', $inCompany('projects')->whereNull('deleted_at')],
            'vendor_id' => ['nullable', 'integer', $inCompany('construction_parties')->where('kind', 'vendor')->whereNull('deleted_at')],
            'status' => ['nullable', Rule::enum(PurchaseOrderStatus::class)],
            'ordered_on' => ['required', 'date'],
            'expected_on' => ['nullable', 'date', 'after_or_equal:ordered_on'],
            'tax' => ['required', 'integer', 'min:0', 'max:999999999'],
            'other_charges' => ['required', 'integer', 'min:0', 'max:999999999'],
            'delivery_to' => ['nullable', 'string', 'max:160'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:60'],
            'items.*.material_id' => ['required', 'integer', $inCompany('materials')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.Quantity::MAX],
            'items.*.rate' => ['required', 'integer', 'min:0', 'max:99999999'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var array<int, array<string, mixed>> $items */
            $items = is_array($this->input('items')) ? $this->input('items') : [];
            $seen = [];

            foreach ($items as $index => $item) {
                $materialId = (int) ($item['material_id'] ?? 0);

                if ($materialId > 0 && in_array($materialId, $seen, true)) {
                    $validator->errors()->add("items.{$index}.material_id", 'This material is already on the order. Change its quantity instead of adding it twice.');
                }

                $seen[] = $materialId;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'An order needs at least one material.',
            'items.min' => 'An order needs at least one material.',
            'expected_on.after_or_equal' => 'The delivery date cannot come before the order date.',
            'items.*.rate.integer' => 'Enter the rate in rupees, such as 410.',
            'items.*.quantity.integer' => 'Enter the quantity as a number, such as 250 or 12.5.',
        ];
    }

    /**
     * Validated data with every rupee figure in paise.
     *
     * @return array<string, mixed>
     */
    public function orderData(): array
    {
        $data = $this->validated();
        $data['tax'] = (int) $data['tax'] * 100;
        $data['other_charges'] = (int) $data['other_charges'] * 100;

        /** @var list<array<string, mixed>> $items */
        $items = $data['items'];

        $data['items'] = array_map(fn (array $item): array => [
            ...$item,
            'rate' => (int) $item['rate'] * 100,
        ], $items);

        return $data;
    }
}
