<?php

namespace Database\Seeders\Demo;

use App\Actions\Documents\StoreDocument;
use App\Enums\DocumentCategory;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A handful of one-page sample PDFs, each plainly marked as a sample, kept
 * against sales, customers, a unit and the group itself.
 */
final class DemoDocumentSeeder
{
    public function run(Company $company, User $owner): int
    {
        if (Document::query()->where('company_id', $company->id)->exists()) {
            return 0;
        }

        $bookings = Booking::query()->where('company_id', $company->id)->with('customer')->orderBy('id')->limit(3)->get();
        $customers = Customer::query()->where('company_id', $company->id)->orderBy('id')->limit(3)->get();
        $unit = Property::query()->where('company_id', $company->id)->whereNotNull('project_id')->orderBy('id')->first();

        $plan = [];

        foreach ($bookings as $b) {
            $plan[] = [$b, DocumentCategory::Agreement, "Agreement for sale, {$b->reference}", null];
            $plan[] = [$b, DocumentCategory::Payment, "Token receipt, {$b->reference}", null];
        }

        foreach ($customers as $c) {
            $plan[] = [$c, DocumentCategory::Identity, "PAN card, {$c->name}", null];
        }

        if ($unit !== null) {
            $plan[] = [$unit, DocumentCategory::Plan, "Floor plan, {$unit->name}", null];
        }

        $plan[] = [null, DocumentCategory::Approval, 'RERA registration certificate', now()->addYears(3)->toDateString()];
        $plan[] = [null, DocumentCategory::Approval, 'Fire NOC', now()->subMonth()->toDateString()];
        $plan[] = [null, DocumentCategory::Plan, 'Approved layout plan', null];

        $added = 0;

        foreach ($plan as [$record, $category, $name, $expires]) {
            $bytes = self::pdf($name, $company->name);
            $path = 'documents/'.$company->id.'/'.Str::uuid()->toString().'.pdf';
            Storage::disk(StoreDocument::DISK)->put($path, $bytes);

            $document = new Document;
            $document->forceFill([
                'company_id' => $company->id,
                'project_id' => $record?->project_id,
                'customer_id' => $record instanceof Customer ? $record->id : null,
                'property_id' => $record instanceof Property ? $record->id : null,
                'booking_id' => $record instanceof Booking ? $record->id : null,
                'name' => $name,
                'category' => $category,
                'path' => $path,
                'original_name' => Str::slug($name).'.pdf',
                'mime' => 'application/pdf',
                'size' => strlen($bytes),
                'expires_on' => $expires,
                'notes' => 'Sample file for the demo.',
                'uploaded_by' => $owner->id,
            ])->save();
            $added++;
        }

        return $added;
    }

    /** A one-page PDF that says what it is and that it is a sample. */
    private static function pdf(string $title, string $group): string
    {
        $esc = fn (string $s): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', '', $s) ?? '');
        $stream = "BT /F1 20 Tf 72 740 Td ({$esc($title)}) Tj ET\n"
            ."BT /F1 12 Tf 72 710 Td ({$esc($group)}) Tj ET\n"
            ."BT /F1 12 Tf 72 680 Td (Sample document for the Irifly CRM demo. Not a real record.) Tj ET\n";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
