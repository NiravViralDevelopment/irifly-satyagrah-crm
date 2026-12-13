<?php

namespace App\Http\Controllers\Documents;

use App\Actions\Documents\StoreDocument;
use App\Enums\DocumentCategory;
use App\Http\Controllers\Controller;
use App\Http\Presenters\DocumentPresenter;
use App\Http\Requests\DocumentRequest;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\RecordLookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Every file in the group: agreements, identity proofs, receipts and approvals,
 * each kept against the record it belongs to.
 */
class DocumentController extends Controller
{
    public const KINDS = ['lead', 'customer', 'property', 'booking', 'group'];

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::enum(DocumentCategory::class)],
            'kind' => ['nullable', Rule::in(self::KINDS)],
            'expired' => ['nullable', 'boolean'],
        ]);

        $base = fn (): Builder => $this->filtered($user, $filters);
        $page = $base()->with(['lead', 'customer', 'property', 'booking.customer', 'uploader'])
            ->latest('id')->paginate(40)->withQueryString();

        $all = Document::query()->visibleTo($user)->inProject(CurrentProject::id())->withLiveRecord();

        return Inertia::render('documents/index', [
            'documents' => [
                'data' => array_map(fn (Document $d): array => DocumentPresenter::summary($d, $user), $page->items()),
                'meta' => [
                    'currentPage' => $page->currentPage(),
                    'lastPage' => $page->lastPage(),
                    'perPage' => $page->perPage(),
                    'total' => $page->total(),
                    'from' => $page->firstItem(),
                    'to' => $page->lastItem(),
                ],
                'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
            ],
            'totals' => [
                'count' => (clone $all)->count(),
                'bytes' => (int) (clone $all)->sum('size'),
                'expired' => (clone $all)->whereNotNull('expires_on')->whereDate('expires_on', '<', CurrentCompany::today())->count(),
            ],
            'filters' => [
                'q' => $filters['q'] ?? '',
                'category' => $filters['category'] ?? '',
                'kind' => $filters['kind'] ?? '',
                'expired' => (bool) ($filters['expired'] ?? false),
            ],
            'options' => DocumentPresenter::options(),
            'can' => ['groupFiles' => $user->canManageLeads()],
        ]);
    }

    /** Which lead, customer or listing a new file belongs to. */
    public function lookup(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['results' => RecordLookup::search($user, (string) $request->query('q', ''), ['customer', 'lead', 'property'], 6)]);
    }

    public function store(DocumentRequest $request, StoreDocument $store): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();
        $record = null;

        if (($data['record_type'] ?? null) !== null) {
            $record = match ($data['record_type']) {
                'lead' => Lead::query()->find((int) $data['record_id']),
                'customer' => Customer::query()->find((int) $data['record_id']),
                'property' => Property::query()->find((int) $data['record_id']),
                'booking' => Booking::query()->find((int) $data['record_id']),
                default => null,
            };

            if ($record === null || ! $user->can('view', $record)) {
                throw ValidationException::withMessages(['record_id' => 'Choose a lead, customer, listing or sale you can see.']);
            }
        } elseif (! $user->canManageLeads()) {
            throw ValidationException::withMessages(['record_id' => 'Choose the lead, customer or listing this file belongs to.']);
        }

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages(['file' => 'Choose one file to upload.']);
        }

        $document = $store->handle($file, $record, $user, [
            'name' => $data['name'] ?? null,
            'category' => DocumentCategory::from($data['category']),
            'expires_on' => $data['expires_on'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->toast("{$document->name} added.");

        return back();
    }

    public function update(DocumentRequest $request, Document $document): RedirectResponse
    {
        $data = $request->validated();
        $document->fill([
            'name' => $data['name'],
            'category' => $data['category'],
            'expires_on' => $data['expires_on'] ?? null,
            'notes' => $data['notes'] ?? null,
        ])->save();

        $this->toast('Document saved.');

        return back();
    }

    /** Open a PDF or photo in the browser; other files download. */
    public function file(Request $request, Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);
        $disk = Storage::disk(StoreDocument::DISK);
        abort_unless($disk->exists($document->path), 404);

        $download = $request->boolean('download') || ! $document->showsInline();

        return $disk->response($document->path, $document->original_name, [
            'Content-Type' => $document->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $download ? 'attachment' : 'inline');
    }

    public function destroy(Document $document): RedirectResponse
    {
        Gate::authorize('delete', $document);
        $name = $document->name;
        StoreDocument::delete($document);
        $this->toast("{$name} removed.");

        return back();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Document>
     */
    private function filtered(User $user, array $filters): Builder
    {
        return Document::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->withLiveRecord()
            ->when($filters['category'] ?? null, fn (Builder $q, string $c) => $q->where('category', $c))
            ->when($filters['kind'] ?? null, function (Builder $q, string $kind): void {
                match ($kind) {
                    'group' => $q->whereNull('lead_id')->whereNull('customer_id')->whereNull('property_id')->whereNull('booking_id'),
                    default => $q->whereNotNull($kind.'_id'),
                };
            })
            ->when((bool) ($filters['expired'] ?? false), fn (Builder $q) => $q->whereNotNull('expires_on')->whereDate('expires_on', '<', CurrentCompany::today()))
            ->when($filters['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('original_name', 'like', $like)
                    ->orWhereHas('lead', fn (Builder $s) => $s->where('name', 'like', $like))
                    ->orWhereHas('customer', fn (Builder $s) => $s->where('name', 'like', $like))
                    ->orWhereHas('property', fn (Builder $s) => $s->where('name', 'like', $like)->orWhere('reference', 'like', $like))
                    ->orWhereHas('booking', fn (Builder $s) => $s->where('reference', 'like', $like)));
            });
    }
}
