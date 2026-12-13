<?php

namespace App\Http\Controllers\Leads;

use App\Actions\Leads\ImportLeads;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export leads to CSV, import leads from CSV, and download the import template. */
class LeadCsvController extends Controller
{
    /** Column order for the template, imports and exports. */
    public const COLUMNS = [
        'name', 'mobile', 'email', 'interested_property', 'budget_from', 'budget_to',
        'preferred_location', 'property_category', 'source', 'campaign', 'status', 'assigned_to_email',
        'next_follow_up', 'notes',
    ];

    public function download(Request $request): StreamedResponse
    {
        Gate::authorize('manage', Lead::class);
        $user = $request->user();
        $filters = LeadController::validatedFilters($request);
        $timezone = CurrentCompany::timezone();

        $query = Lead::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->filter(Arr::except($filters, ['sort']), $timezone)
            ->with(['assignee', 'campaign'])
            ->sorted($filters['sort'] ?? null);

        $name = 'irifly-leads-'.now($timezone)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $timezone): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads ₹ and Hindi correctly
            fputcsv($out, [...self::COLUMNS, 'created_at'], escape: '');

            // Free text starting with = + - @ would run as a formula in Excel; prefix it with an apostrophe.
            $safe = fn (?string $v): ?string => $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

            $query->chunkById(500, function ($leads) use ($out, $timezone, $safe): void {
                foreach ($leads as $lead) {
                    fputcsv($out, [
                        $safe($lead->name),
                        $lead->mobile,
                        $safe($lead->email),
                        $safe($lead->interested_property),
                        $lead->budget_from === null ? '' : intdiv($lead->budget_from, 100),
                        $lead->budget_to === null ? '' : intdiv($lead->budget_to, 100),
                        $safe($lead->preferred_location),
                        $lead->property_category?->label(),
                        $lead->source->label(),
                        $safe($lead->campaign?->name),
                        $lead->status->label(),
                        $lead->assignee?->email,
                        $lead->next_follow_up_at?->setTimezone($timezone)->format('d/m/Y H:i'),
                        $safe($lead->notes),
                        $lead->created_at->setTimezone($timezone)->format('d/m/Y H:i'),
                    ], escape: '');
                }
            });

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage', Lead::class);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS, escape: '');
            fputcsv($out, [
                'Rohan Mehta', '9820041123', 'rohan@example.com', '3 BHK, Skyline Heights', '12000000', '15000000',
                'Andheri West', 'Residential', 'Website', '', 'New', '', '10/12/2026 11:00', 'Wants east-facing flat',
            ], escape: '');
            fclose($out);
        }, 'irifly-leads-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function upload(Request $request, ImportLeads $import): RedirectResponse
    {
        Gate::authorize('manage', Lead::class);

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
                ? "Imported {$result['imported']} ".($result['imported'] === 1 ? 'lead' : 'leads').($result['skipped'] ? ", skipped {$result['skipped']}." : '.')
                : 'No leads were imported.',
            $result['imported'] > 0 ? 'success' : 'error',
        );

        return to_route('leads.index');
    }
}
