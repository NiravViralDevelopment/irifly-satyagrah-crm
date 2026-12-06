<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Presenters\PlatformPresenter;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $logs = AuditLog::query()->with(['user', 'company'])
            ->when($q !== '', function (Builder $query) use ($q): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
                $query->where(fn (Builder $w) => $w->where('summary', 'like', $like)->orWhere('action', 'like', $like));
            })
            ->latest('created_at')->latest('id')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('admin/audit', [
            'logs' => [
                'data' => array_map(fn (AuditLog $l): array => PlatformPresenter::audit($l), $logs->items()),
                'meta' => [
                    'currentPage' => $logs->currentPage(),
                    'lastPage' => $logs->lastPage(),
                    'perPage' => $logs->perPage(),
                    'total' => $logs->total(),
                    'from' => $logs->firstItem(),
                    'to' => $logs->lastItem(),
                ],
                'links' => ['prev' => $logs->previousPageUrl(), 'next' => $logs->nextPageUrl()],
            ],
            'filters' => ['q' => $q],
        ]);
    }
}
