<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Demo requests from the landing page: who to call, and who has been called. */
class DemoRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = $request->query('tab') === 'contacted' ? 'contacted' : 'new';

        $demos = DemoRequest::query()->with('contactedBy')
            ->when($tab === 'new', fn ($q) => $q->whereNull('contacted_at'), fn ($q) => $q->whereNotNull('contacted_at'))
            ->latest('created_at')->latest('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('admin/demos', [
            'demos' => [
                'data' => array_map(fn (DemoRequest $d): array => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'mobile' => $d->mobile,
                    'email' => $d->email,
                    'business' => $d->business,
                    'city' => $d->city,
                    'teamSize' => $d->team_size,
                    'message' => $d->message,
                    'at' => $d->created_at->toIso8601String(),
                    'contactedAt' => $d->contacted_at?->toIso8601String(),
                    'contactedBy' => $d->contactedBy?->name,
                ], $demos->items()),
                'meta' => [
                    'currentPage' => $demos->currentPage(),
                    'lastPage' => $demos->lastPage(),
                    'perPage' => $demos->perPage(),
                    'total' => $demos->total(),
                    'from' => $demos->firstItem(),
                    'to' => $demos->lastItem(),
                ],
                'links' => ['prev' => $demos->previousPageUrl(), 'next' => $demos->nextPageUrl()],
            ],
            'tab' => $tab,
            'counts' => [
                'new' => DemoRequest::query()->whereNull('contacted_at')->count(),
                'contacted' => DemoRequest::query()->whereNotNull('contacted_at')->count(),
            ],
        ]);
    }

    /** Mark as called, or back to new. */
    public function update(Request $request, DemoRequest $demo): RedirectResponse
    {
        $contacted = $request->boolean('contacted');

        $demo->forceFill([
            'contacted_at' => $contacted ? now() : null,
            'contacted_by' => $contacted ? $request->user()->id : null,
        ])->save();

        $this->toast($contacted ? "{$demo->name} marked as contacted." : "{$demo->name} moved back to new.");

        return back();
    }
}
