<?php

namespace App\Http\Presenters;

use App\Enums\DocumentCategory;
use App\Enums\Module;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\ProjectNames;
use App\Support\RecordLookup;

/** Documents as the pages need them. */
final class DocumentPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Document $d, ?User $viewer = null): array
    {
        $today = now(CurrentCompany::timezone())->toDateString();

        return [
            'id' => $d->id,
            'name' => $d->name,
            'category' => ['value' => $d->category->value, 'label' => $d->category->label(), 'short' => $d->category->short()],
            'originalName' => $d->original_name,
            'kind' => self::kind($d->mime),
            'size' => $d->size,
            'inline' => $d->showsInline(),
            'expiresOn' => $d->expires_on?->toDateString(),
            'expired' => $d->expires_on !== null && $d->expires_on->toDateString() < $today,
            'notes' => $d->notes,
            'uploadedBy' => $d->uploader?->name,
            'uploadedById' => $d->uploaded_by,
            'createdAt' => $d->created_at->toIso8601String(),
            'project' => ProjectNames::ref($d->project_id),
            'record' => self::record($d->record()),
            'canEdit' => $viewer !== null && $viewer->can('update', $d),
        ];
    }

    /**
     * The record a file belongs to, and where to open it.
     *
     * @return array{kind: string, id: int, name: string, mobile: string|null, label: string}|null
     */
    public static function record(Lead|Customer|Property|Booking|null $record): ?array
    {
        if ($record instanceof Booking) {
            return [
                'kind' => 'booking',
                'id' => $record->id,
                'name' => $record->customer?->name ?? $record->reference,
                'mobile' => null,
                'label' => 'Sale '.$record->reference,
            ];
        }

        return RecordLookup::describe($record);
    }

    /** pdf, image, sheet, doc or other: picks the icon. */
    public static function kind(string $mime): string
    {
        return match (true) {
            $mime === 'application/pdf' => 'pdf',
            str_starts_with($mime, 'image/') => 'image',
            str_contains($mime, 'spreadsheet') || str_contains($mime, 'excel') || $mime === 'text/csv' => 'sheet',
            str_contains($mime, 'word') => 'doc',
            default => 'other',
        };
    }

    /**
     * Files on a lead, customer, listing or sale page.
     *
     * @return array{enabled: bool, items: list<array<string, mixed>>, options: array<string, mixed>}
     */
    public static function forRecord(Lead|Customer|Property|Booking $record, User $user): array
    {
        $enabled = (bool) $user->company?->hasModule(Module::Documents);
        $column = match (true) {
            $record instanceof Lead => 'lead_id',
            $record instanceof Customer => 'customer_id',
            $record instanceof Property => 'property_id',
            default => 'booking_id',
        };
        $relation = str_replace('_id', '', $column);

        $items = $enabled
            ? Document::query()->where($column, $record->id)->with('uploader')->latest('id')->limit(50)->get()
                ->map(function (Document $d) use ($record, $relation, $user): array {
                    $d->setRelation($relation, $record);

                    return self::summary($d, $user);
                })->all()
            : [];

        return ['enabled' => $enabled, 'items' => array_values($items), 'options' => self::options()];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'categories' => DocumentCategory::options(),
            'maxMb' => 10,
            'accept' => '.pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.csv,.txt',
        ];
    }
}
