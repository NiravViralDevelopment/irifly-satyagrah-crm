<?php

namespace App\Http\Controllers\Customers;

use App\Actions\Customers\ImportCustomers;
use App\Enums\RequirementStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerRequirement;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use App\Support\CurrentProject;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export customers to CSV, import customers from CSV, and download the import template. */
class CustomerCsvController extends Controller
{
    /** Column order for the template, imports and exports. Requirement columns describe the first active requirement. */
    public const COLUMNS = [
        'type', 'name', 'mobile', 'alternate_mobile', 'email', 'preferred_contact', 'address', 'city', 'pincode',
        'occupation', 'organisation', 'date_of_birth', 'source', 'assigned_to_email', 'notes',
        'intent', 'property_category', 'property_type', 'bedrooms', 'budget_from', 'budget_to', 'locations', 'timeline',
    ];

    public function download(Request $request): StreamedResponse
    {
        Gate::authorize('manage', Customer::class);
        $user = $request->user();
        $filters = CustomerController::validatedFilters($request);
        $timezone = CurrentCompany::timezone();

        $query = Customer::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->filter(Arr::except($filters, ['sort']))
            ->with(['assignee', 'requirements' => fn ($q) => $q->where('status', RequirementStatus::Active)->latest()->latest('id')])
            ->sorted($filters['sort'] ?? null);

        $name = 'irifly-customers-'.now($timezone)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $timezone): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads ₹ and Hindi correctly
            fputcsv($out, [...self::COLUMNS, 'created_at'], escape: '');

            // Free text starting with = + - @ would run as a formula in Excel; prefix it with an apostrophe.
            $safe = fn (?string $v): ?string => $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

            $query->chunkById(500, function ($customers) use ($out, $timezone, $safe): void {
                foreach ($customers as $c) {
                    /** @var CustomerRequirement|null $r */
                    $r = $c->requirements->first();

                    fputcsv($out, [
                        $c->type->label(),
                        $safe($c->name),
                        $c->mobile,
                        $c->alternate_mobile,
                        $safe($c->email),
                        $c->preferred_contact->label(),
                        $safe($c->address),
                        $safe($c->city),
                        $c->pincode,
                        $safe($c->occupation),
                        $safe($c->organisation),
                        $c->date_of_birth?->format('d/m/Y'),
                        $c->source->label(),
                        $c->assignee?->email,
                        $safe($c->notes),
                        $r?->intent->label(),
                        $r?->property_category?->label(),
                        $r?->property_type?->label(),
                        $r?->bedrooms,
                        $r?->budget_from === null ? '' : intdiv($r->budget_from, 100),
                        $r?->budget_to === null ? '' : intdiv($r->budget_to, 100),
                        $safe($r?->locations),
                        $r?->timeline?->label(),
                        $c->created_at->setTimezone($timezone)->format('d/m/Y H:i'),
                    ], escape: '');
                }
            });

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage', Customer::class);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS, escape: '');
            fputcsv($out, [
                'Buyer', 'Rohan Mehta', '9820041123', '', 'rohan@example.com', 'WhatsApp', '12 Hill Road, Bandra West',
                'Mumbai', '400050', 'Doctor', '', '25/08/1985', 'Referral', '', 'Prefers weekend visits',
                'Buy', 'Residential', 'Flat / apartment', '3', '12000000', '15000000', 'Andheri West, Powai', 'Within 3 months',
            ], escape: '');
            fputcsv($out, [
                'Seller', 'Meena Shah', '9930022871', '', '', 'Phone call', '', 'Pune', '', '', '', '', 'Walk-in', '', '',
                'Sell', 'Residential', 'Flat / apartment', '2', '9500000', '', 'Baner', '',
            ], escape: '');
            fclose($out);
        }, 'irifly-customers-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function upload(Request $request, ImportCustomers $import): RedirectResponse
    {
        Gate::authorize('manage', Customer::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file.mimes' => 'Upload a CSV file. In Excel, use File, Save as, CSV UTF-8.',
            'file.max' => 'The file is larger than 2 MB. Split it into smaller files.',
        ]);

        $result = $import->handle($request->file('file')->getRealPath(), $request->user());

        Inertia::flash('import', $result);
        $this->toast(
            $result['imported'] > 0
                ? "Imported {$result['imported']} ".($result['imported'] === 1 ? 'customer' : 'customers').($result['skipped'] ? ", skipped {$result['skipped']}." : '.')
                : 'No customers were imported.',
            $result['imported'] > 0 ? 'success' : 'error',
        );

        return to_route('customers.index');
    }
}
