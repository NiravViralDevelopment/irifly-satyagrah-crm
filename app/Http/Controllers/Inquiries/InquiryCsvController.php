<?php

namespace App\Http\Controllers\Inquiries;

use App\Actions\Inquiries\ImportInquiries;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export inquiries, import them (for example from a property portal), and download the template. */
class InquiryCsvController extends Controller
{
    public const COLUMNS = [
        'name', 'mobile', 'email', 'channel', 'received_at', 'message', 'listing_reference', 'intent',
        'property_category', 'property_type', 'bedrooms', 'budget_from', 'budget_to', 'locations', 'status',
        'assigned_to_email',
    ];

    public function download(Request $request): StreamedResponse
    {
        Gate::authorize('manage', Inquiry::class);
        $user = $request->user();
        $filters = InquiryController::validatedFilters($request);
        $timezone = CurrentCompany::timezone();

        $query = Inquiry::query()->visibleTo($user)->inProject(CurrentProject::id())->filter($filters)->with(['assignee', 'property'])->latest('received_at');
        $name = 'irifly-inquiries-'.now($timezone)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $timezone): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['reference', ...self::COLUMNS, 'first_reply_at', 'closed_at'], escape: '');

            $safe = fn (?string $v): ?string => $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
            $time = fn ($t): ?string => $t?->setTimezone($timezone)->format('d/m/Y H:i');

            $query->chunkById(500, function ($inquiries) use ($out, $safe, $time): void {
                foreach ($inquiries as $i) {
                    fputcsv($out, [
                        $i->reference,
                        $safe($i->name),
                        $i->mobile,
                        $safe($i->email),
                        $i->channel->label(),
                        $time($i->received_at),
                        $safe($i->message),
                        $i->property?->reference,
                        $i->intent?->label(),
                        $i->property_category?->label(),
                        $i->property_type?->label(),
                        $i->bedrooms,
                        $i->budget_from === null ? '' : intdiv($i->budget_from, 100),
                        $i->budget_to === null ? '' : intdiv($i->budget_to, 100),
                        $safe($i->locations),
                        $i->status->label(),
                        $i->assignee?->email,
                        $time($i->responded_at),
                        $time($i->closed_at),
                    ], escape: '');
                }
            });

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('manage', Inquiry::class);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS, escape: '');
            fputcsv($out, [
                'Rohan Mehta', '9820041123', 'rohan@example.com', 'Property portal', '05/12/2026 14:30',
                'Is the 3 BHK still available? Can I visit on Sunday?', 'P-0002', 'Buy', 'Residential', 'Flat / apartment',
                '3', '12000000', '15000000', 'Andheri West, Powai', 'New', '',
            ], escape: '');
            fclose($out);
        }, 'irifly-inquiries-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function upload(Request $request, ImportInquiries $import): RedirectResponse
    {
        Gate::authorize('manage', Inquiry::class);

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
                ? "Imported {$result['imported']} ".($result['imported'] === 1 ? 'inquiry' : 'inquiries').($result['skipped'] ? ", skipped {$result['skipped']}." : '.')
                : 'No inquiries were imported.',
            $result['imported'] > 0 ? 'success' : 'error',
        );

        return to_route('inquiries.index');
    }
}
