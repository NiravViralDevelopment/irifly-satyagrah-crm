<?php

namespace App\Actions\Inquiries;

use App\Actions\Leads\SaveLead;
use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use App\Support\References;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The front desk for every inquiry, typed in, imported or (later) from a website form.
 * The inquiry is linked to the customer and the lead with the same mobile number;
 * someone the company has never heard from becomes a new lead.
 */
final class RecordInquiry
{
    public const FIELDS = [
        'name', 'mobile', 'email', 'channel', 'received_at', 'message', 'property_id', 'intent',
        'property_category', 'property_type', 'bedrooms', 'budget_from', 'budget_to', 'locations', 'project_id',
    ];

    public function __construct(private SaveLead $saveLead) {}

    /**
     * @param  array<string, mixed>  $data  validated (mobile in E.164, money in paise)
     * @return array{inquiry: Inquiry, lead_created: bool}
     */
    public function handle(array $data, User $by, InquiryActivityType $how = InquiryActivityType::Received): array
    {
        return DB::transaction(function () use ($data, $by, $how): array {
            $companyId = (int) $by->company_id;
            $property = empty($data['property_id']) ? null : Property::query()->where('company_id', $companyId)->find((int) $data['property_id']);

            $customer = Customer::query()->where('company_id', $companyId)->where('mobile', $data['mobile'])->first();
            $lead = Lead::query()->where('company_id', $companyId)->where('mobile', $data['mobile'])->latest()->first();
            $leadCreated = false;
            // An inquiry about a listing in a project belongs to that project unless one was chosen.
            $data['project_id'] = ($data['project_id'] ?? null) ?: $property?->project_id;

            if ($customer === null && $lead === null) {
                $lead = $this->saveLead->create([
                    'name' => $data['name'],
                    'mobile' => $data['mobile'],
                    'email' => $data['email'] ?? null,
                    'source' => $data['channel'],
                    'property_id' => $property?->id,
                    'project_id' => $data['project_id'],
                    'interested_property' => $property?->name,
                    'property_category' => $data['property_category'] ?? $property?->property_category,
                    'budget_from' => $data['budget_from'] ?? null,
                    'budget_to' => $data['budget_to'] ?? null,
                    'preferred_location' => self::firstPlace($data['locations'] ?? null) ?? $property?->locality,
                    'notes' => isset($data['message']) ? Str::limit((string) $data['message'], 4900) : null,
                    'assigned_to' => $this->assignee($data, $by, null),
                ], $by);
                $leadCreated = true;
            }

            $inquiry = new Inquiry;
            $inquiry->company_id = $companyId;
            $inquiry->created_by = $by->id;
            $inquiry->fill(array_intersect_key($data, array_flip(self::FIELDS)));
            $inquiry->received_at = isset($data['received_at']) ? Carbon::parse($data['received_at']) : now();
            $inquiry->status = InquiryStatus::tryFrom((string) ($data['status'] ?? '')) ?? InquiryStatus::New;
            $inquiry->assigned_to = $this->assignee($data, $by, $customer->assigned_to ?? $lead?->assigned_to);
            $inquiry->forceFill([
                'reference' => References::next(Inquiry::class, $companyId, 'INQ'),
                'lead_id' => $lead?->id,
                'customer_id' => $customer?->id,
                'closed_at' => $inquiry->status->isOpen() ? null : now(),
            ]);
            $inquiry->save();

            $inquiry->log($how, $by, null, array_filter([
                'lead_id' => $lead?->id,
                'customer_id' => $customer?->id,
                'lead_created' => $leadCreated,
            ]));

            $meta = ['inquiry_id' => $inquiry->id, 'reference' => $inquiry->reference];
            $lead?->log(ActivityType::InquiryReceived, $by, $inquiry->message, $meta);
            $customer?->log(CustomerActivityType::InquiryReceived, $by, $inquiry->message, $meta);

            return ['inquiry' => $inquiry, 'lead_created' => $leadCreated];
        });
    }

    /**
     * Who looks after the inquiry: the person chosen; otherwise whoever already
     * looks after this customer or lead; a sales agent's own inquiries are theirs.
     *
     * @param  array<string, mixed>  $data
     */
    private function assignee(array $data, User $by, ?int $existing): ?int
    {
        if (! $by->canManageLeads()) {
            return $by->id;
        }

        return isset($data['assigned_to']) ? (int) $data['assigned_to'] : $existing;
    }

    private static function firstPlace(?string $locations): ?string
    {
        $first = trim((string) strtok((string) $locations, ',/;'));

        return $first === '' ? null : Str::limit($first, 150, '');
    }
}
