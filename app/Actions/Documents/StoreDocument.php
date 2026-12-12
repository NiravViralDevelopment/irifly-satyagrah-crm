<?php

namespace App\Actions\Documents;

use App\Enums\DocumentCategory;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentProject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Keep an uploaded file on the private disk, under the group's own folder,
 * with a random name so nothing can be guessed from the address.
 */
final class StoreDocument
{
    public const DISK = 'local';

    /**
     * @param  array{name?: string|null, category: DocumentCategory, expires_on?: string|null, notes?: string|null}  $details
     */
    public function handle(UploadedFile $file, Lead|Customer|Property|Booking|null $record, User $by, array $details): Document
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?? 'bin'));
        $path = $file->storeAs('documents/'.$by->company_id, Str::uuid()->toString().'.'.$extension, self::DISK);

        if ($path === false) {
            throw new RuntimeException('The file could not be saved. Try again.');
        }

        $original = Str::limit($file->getClientOriginalName(), 250, '');
        $name = trim((string) ($details['name'] ?? '')) ?: Str::limit(pathinfo($original, PATHINFO_FILENAME), 160, '');

        $document = new Document([
            'name' => $name,
            'category' => $details['category'],
            'path' => $path,
            'original_name' => $original,
            'mime' => (string) ($file->getMimeType() ?? 'application/octet-stream'),
            'size' => (int) $file->getSize(),
            'expires_on' => $details['expires_on'] ?? null,
            'notes' => $details['notes'] ?? null,
        ]);
        $document->forceFill([
            'company_id' => $by->company_id,
            'project_id' => $record?->project_id ?? CurrentProject::id(),
            'lead_id' => $record instanceof Lead ? $record->id : null,
            'customer_id' => $record instanceof Customer ? $record->id : null,
            'property_id' => $record instanceof Property ? $record->id : null,
            'booking_id' => $record instanceof Booking ? $record->id : null,
            'uploaded_by' => $by->id,
        ])->save();

        return $document;
    }

    /** Remove the row and the file behind it. */
    public static function delete(Document $document): void
    {
        $path = $document->path;
        $document->delete();
        Storage::disk(self::DISK)->delete($path);
    }
}
