<?php

namespace App\Http\Requests;

use App\Actions\Construction\MoveStock;
use App\Enums\StockMovementKind;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\IndianInput;
use App\Support\Quantity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Stock coming onto a site or going out to the work. Quantities come in as
 * units and are kept in thousandths; the rate comes in as rupees.
 */
class StockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'quantity' => Quantity::parse($this->input('quantity')),
            'rate' => IndianInput::rupees($this->input('rate')) ?? 0,
            'milestone_id' => $this->filled('milestone_id') ? $this->input('milestone_id') : null,
            'party_id' => $this->filled('party_id') ? $this->input('party_id') : null,
            'issued_to' => $this->filled('issued_to') ? $this->input('issued_to') : null,
            'challan' => $this->filled('challan') ? $this->input('challan') : null,
            'notes' => $this->filled('notes') ? $this->input('notes') : null,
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
            'material_id' => ['required', 'integer', $inCompany('materials')->whereNull('deleted_at')],
            'kind' => ['required', Rule::enum(StockMovementKind::class)],
            // An adjustment may be negative; everything else is a size, and the
            // kind decides which way the stock goes.
            'quantity' => ['required', 'integer', 'not_in:0', 'min:-'.Quantity::MAX, 'max:'.Quantity::MAX],
            'rate' => ['required', 'integer', 'min:0', 'max:99999999'],
            'happened_on' => ['required', 'date', 'before_or_equal:'.CurrentCompany::today()],
            'milestone_id' => ['nullable', 'integer', $inCompany('construction_milestones')],
            'party_id' => ['nullable', 'integer', $inCompany('construction_parties')->whereNull('deleted_at')],
            'issued_to' => ['nullable', 'string', 'max:120'],
            'challan' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $kind = StockMovementKind::tryFrom((string) $this->input('kind'));
            $quantity = (int) $this->input('quantity');

            if ($kind !== StockMovementKind::Issue && ! ($kind === StockMovementKind::Adjustment && $quantity < 0)) {
                return;
            }

            $position = app(MoveStock::class)->position(
                (int) $this->input('project_id'),
                (int) $this->input('material_id'),
            );

            $wanted = abs($quantity);

            if ($wanted > $position['inHand']) {
                $validator->errors()->add('quantity', $position['inHand'] > 0
                    ? 'Only '.Quantity::format($position['inHand']).' is on site. Take in the delivery first, or enter less.'
                    : 'Nothing of this material is on site yet. Take in a delivery first.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.required' => 'Enter how much, such as 250 or 12.5.',
            'quantity.integer' => 'Enter the quantity as a number, such as 250 or 12.5.',
            'quantity.not_in' => 'A movement of nothing cannot be recorded.',
            'happened_on.before_or_equal' => 'Stock cannot move on a day that has not come yet.',
            'rate.integer' => 'Enter the rate in rupees, such as 410.',
        ];
    }

    /**
     * Validated data with the rate in paise.
     *
     * @return array<string, mixed>
     */
    public function movementData(): array
    {
        $data = $this->validated();
        $data['rate'] = (int) $data['rate'] * 100;

        return $data;
    }
}
