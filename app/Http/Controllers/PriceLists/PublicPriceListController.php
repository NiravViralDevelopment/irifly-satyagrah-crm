<?php

namespace App\Http\Controllers\PriceLists;

use App\Actions\Documents\StoreDocument;
use App\Enums\Module;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Document;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The price list a buyer opens from a shared link: units on sale now at
 * today's prices, and the brochures to download. No sign-in; the long
 * random token in the link is the key.
 */
class PublicPriceListController extends Controller
{
    public const MAX_UNITS = 500;

    public function show(string $token): Response
    {
        [$list, $company] = self::open($token);

        $list->forceFill(['views' => $list->views + 1, 'last_viewed_at' => now()])->saveQuietly();

        $units = $list->units()
            ->with('cover')
            ->orderByRaw('status = ? desc', [PropertyStatus::Available->value])->orderBy('project_id')->orderBy('property_type')->orderBy('bedrooms')->orderBy('floor')->orderBy('unit_number')->orderBy('reference')
            ->limit(self::MAX_UNITS)
            ->get();

        $projects = Project::query()->withoutGlobalScopes()->where('company_id', $company->id)
            ->whereIn('id', $units->pluck('project_id')->filter()->unique()->values())
            ->pluck('name', 'id');
        $project = $list->project_id !== null
            ? Project::query()->withoutGlobalScopes()->where('company_id', $company->id)->find($list->project_id)
            : null;

        return Inertia::render('public/price-list', [
            'token' => $token,
            'company' => ['name' => $company->name, 'logo' => $company->logoUrl(), 'phone' => $company->phone, 'slug' => $company->slug],
            'list' => [
                'title' => $list->title,
                'notes' => $list->notes,
                'project' => $project ? [
                    'name' => $project->name,
                    'place' => implode(', ', array_filter([$project->locality, $project->city])) ?: null,
                    'rera' => $project->rera_number,
                ] : null,
                'updatedAt' => now()->toIso8601String(),
            ],
            'units' => $units->map(fn (Property $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'unitNumber' => $p->unit_number,
                'project' => $p->project_id !== null ? ($projects[$p->project_id] ?? null) : $p->project_name,
                'type' => $p->property_type->label(),
                'bedrooms' => $p->bedrooms,
                'area' => $p->area !== null ? rtrim(rtrim((string) $p->area, '0'), '.').' '.$p->area_unit->label() : null,
                'floor' => $p->floor,
                'facing' => $p->facing?->label(),
                'possession' => $p->possession?->label(),
                'price' => $p->price,
                'negotiable' => $p->price_negotiable,
                'monthly' => $p->listing_type->isMonthly(),
                'available' => $p->status === PropertyStatus::Available,
                'status' => $p->status->label(),
                'photo' => $p->cover instanceof PropertyImage ? $p->cover->thumbUrl() : null,
            ])->values()->all(),
            'brochures' => $list->brochures()->get(['id', 'name', 'mime', 'size'])
                ->map(fn (Document $d): array => ['id' => $d->id, 'name' => $d->name, 'size' => $d->size, 'pdf' => $d->mime === 'application/pdf'])
                ->all(),
        ]);
    }

    public function brochure(string $token, int $document): StreamedResponse
    {
        [$list] = self::open($token);
        $file = $list->brochures()->whereKey($document)->firstOrFail();
        $disk = Storage::disk(StoreDocument::DISK);
        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->original_name, [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * The list and its group, when both are open for business.
     *
     * @return array{0: PriceList, 1: Company}
     */
    private static function open(string $token): array
    {
        $list = PriceList::query()->withoutGlobalScopes()->where('token', $token)->where('is_active', true)->first();
        $company = $list ? Company::query()->find($list->company_id) : null;

        abort_if($list === null || $company === null || ! $company->subscription()->allowsAccess() || ! $company->hasModule(Module::Properties), 404);

        return [$list, $company];
    }
}
