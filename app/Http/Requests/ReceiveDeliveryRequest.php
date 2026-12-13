<?php

namespace App\Http\Requests;

use App\Support\CurrentCompany;
use App\Support\Quantity;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What arrived against an order. Quantities come in as units and are kept in
 * thousandths.
 */
class ReceiveDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        /** @var array<int, array<string, mixed>> $lines */
        $lines = is_array($this->input('lines')) ? $this->input('lines') : [];

        $this->merge([
            'challan' => $this->filled('challan') ? $this->input('challan') : null,
            'notes' => $this->filled('notes') ? $this->input('notes') : null,
            'lines' => array_values(array_map(fn (array $line): array => [
                ...$line,
                'quantity' => Quantity::parse($line['quantity'] ?? null) ?? 0,
            ], $lines)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'happened_on' => ['required', 'date', 'before_or_equal:'.CurrentCompany::today()],
            'challan' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:60'],
            'lines.*.item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'integer', 'min:0', 'max:'.Quantity::MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'happened_on.before_or_equal' => 'A delivery cannot be dated in the future.',
            'lines.*.quantity.integer' => 'Enter the quantity as a number, such as 250 or 12.5.',
        ];
    }

    /**
     * The lines that actually carry a delivery.
     *
     * @return list<array{item_id: int, quantity: int}>
     */
    public function lines(): array
    {
        /** @var list<array<string, mixed>> $lines */
        $lines = $this->validated()['lines'];

        return array_values(array_filter(array_map(fn (array $line): array => [
            'item_id' => (int) $line['item_id'],
            'quantity' => (int) $line['quantity'],
        ], $lines), fn (array $line): bool => $line['quantity'] > 0));
    }
}
