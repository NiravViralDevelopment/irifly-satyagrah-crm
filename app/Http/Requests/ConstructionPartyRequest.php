<?php

namespace App\Http\Requests;

use App\Enums\PartyKind;
use App\Models\ConstructionParty;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Adding or editing a contractor or vendor. */
class ConstructionPartyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            ...collect(['trade', 'contact_person', 'mobile', 'email', 'gstin', 'city', 'address', 'notes'])
                ->mapWithKeys(fn (string $k): array => [$k => $this->filled($k) ? trim((string) $this->input($k)) : null])
                ->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $party = $this->route('party');

        return [
            'kind' => ['required', Rule::enum(PartyKind::class)],
            'name' => [
                'required', 'string', 'max:160',
                Rule::unique('construction_parties', 'name')
                    ->where(fn ($q) => $q->where('company_id', $user->company_id)->whereNull('deleted_at'))
                    ->ignore($party instanceof ConstructionParty ? $party->id : null),
            ],
            'trade' => ['nullable', 'string', 'max:80'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:160'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => 'You already have a contractor or vendor with this name.'];
    }
}
