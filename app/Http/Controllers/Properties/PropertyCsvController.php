<?php

namespace App\Http\Controllers\Properties;

use App\Actions\Properties\ImportProperties;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export listings to CSV, import listings from CSV, and download the import template. */
class PropertyCsvController extends Controller
{
    public const COLUMNS = [
        'name', 'listing_type', 'property_category', 'property_type', 'status', 'price', 'price_negotiable', 'deposit',
        'area', 'area_unit', 'bedrooms', 'bathrooms', 'furnishing', 'parking', 'floor', 'total_floors', 'facing',
        'possession', 'available_from', 'rera_number', 'project_name', 'locality', 'city', 'address', 'pincode',
        'description', 'owner_mobile', 'assigned_to_email',
    ];

    public function download(Request $request): StreamedResponse
    {
        Gate::authorize('manage', Property::class);
        $filters = PropertyController::validatedFilters($request);
        $timezone = CurrentCompany::timezone();

        $query = Property::query()
            ->visibleTo($request->user())
            ->inProject(CurrentProject::id())
            ->filter(Arr::except(PropertyController::queryFilters($filters), ['sort']))
            ->with(['assignee', 'owner'])
            ->sorted($filters['sort'] ?? null);

        $name = 'irifly-properties-'.now($timezone)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $timezone): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['reference', ...self::COLUMNS, 'created_at'], escape: '');

            // Free text starting with = + - @ would run as a formula in Excel; prefix it with an apostrophe.
            $safe = fn (?string $v): ?string => $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

            $query->chunkById(500, function ($properties) use ($out, $timezone, $safe): void {
                foreach ($properties as $p) {
                    fputcsv($out, [
                        $p->reference,
                        $safe($p->name),
                        $p->listing_type->label(),
                        $p->property_category->label(),
                        $p->property_type->label(),
                        $p->status->label(),
                        intdiv($p->price, 100),
                        $p->price_negotiable ? 'Yes' : 'No',
                        $p->deposit === null ? '' : intdiv($p->deposit, 100),
                        $p->area,
                        $p->area_unit->label(),
                        $p->bedrooms,
                        $p->bathrooms,
                        $p->furnishing?->label(),
                        $p->parking,
                        $p->floor,
                        $p->total_floors,
                        $p->facing?->label(),
                        $p->possession?->label(),
                        $p->available_from?->format('d/m/Y'),
                        $p->rera_number,
                        $safe($p->project_name),
                        $safe($p->locality),
                        $safe($p->city),
                        $safe($p->address),
                        $p->pincode,
                        $safe($p->description),
                        $p->owner?->mobile,
                        $p->assignee?->email,
                        $p->created_at->setTimezone($timezone)->format('d/m/Y H:i'),
                    ], escape: '');
                }
            });

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage', Property::class);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS, escape: '');
            fputcsv($out, [
                'Skyline Heights 1204', 'For sale', 'Residential', 'Flat / apartment', 'Available', '14500000', 'Yes', '',
                '1250', 'sq ft', '3', '3', 'Semi-furnished', '2', '12', '22', 'East', 'Ready to move', '', 'P51800012345',
                'Skyline Heights', 'Andheri West', 'Mumbai', 'Off Link Road', '400053', 'Corner flat with a view of the park.',
                '', '',
            ], escape: '');
            fputcsv($out, [
                'Baner office 3B', 'For lease', 'Commercial', 'Office space', 'Available', '180000', 'No', '1080000',
                '2200', 'sq ft', '', '2', 'Fully furnished', '4', '3', '8', '', 'Ready to move', '01/02/2027', '',
                'Business Bay', 'Baner', 'Pune', '', '411045', '40 workstations, 2 cabins.', '', '',
            ], escape: '');
            fclose($out);
        }, 'irifly-properties-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function upload(Request $request, ImportProperties $import): RedirectResponse
    {
        Gate::authorize('manage', Property::class);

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
                ? "Imported {$result['imported']} ".($result['imported'] === 1 ? 'listing' : 'listings').($result['skipped'] ? ", skipped {$result['skipped']}." : '.')
                : 'No listings were imported.',
            $result['imported'] > 0 ? 'success' : 'error',
        );

        return to_route('properties.index');
    }
}
