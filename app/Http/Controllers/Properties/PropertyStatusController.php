<?php

namespace App\Http\Controllers\Properties;

use App\Actions\Properties\ChangePropertyStatus;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PropertyStatusController extends Controller
{
    public function __invoke(Request $request, Property $property, ChangePropertyStatus $change): RedirectResponse
    {
        Gate::authorize('update', $property);
        $user = $request->user();

        $data = $request->validate([
            'status' => ['required', Rule::enum(PropertyStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
            'customer_id' => [
                Rule::requiredIf(fn (): bool => PropertyStatus::tryFrom((string) $request->input('status'))?->needsCustomer() ?? false),
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at'),
            ],
        ], [
            'customer_id.required' => 'Choose the customer for this listing.',
        ]);

        $status = PropertyStatus::from($data['status']);
        $customer = $status->needsCustomer() ? Customer::query()->visibleTo($user)->find((int) $data['customer_id']) : null;

        if ($status->needsCustomer() && $customer === null) {
            return back()->withErrors(['customer_id' => 'Choose a customer you can see.']);
        }

        $change->handle($property, $status, $user, $data['note'] ?? null, $customer);

        $this->toast($customer
            ? "Marked as {$status->label()}: {$customer->name}."
            : "Marked as {$status->label()}.");

        return back();
    }
}
