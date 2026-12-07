<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\SaveTask;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\TaskPresenter;
use App\Http\Requests\TaskRequest;
use App\Models\Task;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\RecordLookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Module 10: tasks with deadlines, priorities, owners and status. Open tasks are
 * listed in the order to do them; done ones newest first.
 */
class TaskController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $timezone = CurrentCompany::timezone();
        $filters = $request->validate([
            'view' => ['nullable', Rule::in(['open', 'done'])],
            'q' => ['nullable', 'string', 'max:100'],
            'assignee' => ['nullable', 'string', 'max:20'],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
        ]);
        $view = $filters['view'] ?? 'open';
        $base = fn (): Builder => $this->filtered($user, $filters);
        $endOfToday = now($timezone)->endOfDay()->utc();

        $page = $base()
            ->when($view === 'done', fn (Builder $q) => $q->where('status', TaskStatus::Done)->latest('completed_at'), fn (Builder $q) => $q->open()->inWorkOrder())
            ->with(['assignee', 'creator', 'completer', 'lead', 'customer', 'property'])
            ->paginate(100)
            ->withQueryString();

        return Inertia::render('tasks/index', [
            'tasks' => [
                'data' => array_map(TaskPresenter::summary(...), $page->items()),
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
            'counts' => [
                'open' => $base()->open()->count(),
                'overdue' => $base()->open()->where('due_at', '<', now())->count(),
                'today' => $base()->open()->whereBetween('due_at', [now(), $endOfToday])->count(),
                'done' => $base()->where('status', TaskStatus::Done)->count(),
            ],
            'filters' => ['view' => $view, 'q' => $filters['q'] ?? '', 'assignee' => $filters['assignee'] ?? '', 'priority' => $filters['priority'] ?? ''],
            'team' => LeadPresenter::team($user),
            'options' => TaskPresenter::options(),
            'can' => ['assign' => $user->canManageLeads()],
            'me' => $user->id,
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        return response()->json([
            'results' => RecordLookup::search($request->user(), (string) $request->query('q', ''), ['lead', 'customer', 'property']),
        ]);
    }

    public function store(TaskRequest $request, SaveTask $save): RedirectResponse
    {
        $task = $save->create($request->validated(), $request->deadline(), $request->user());
        $this->toast('Task added'.($task->assigned_to !== $request->user()->id && $task->assignee ? " for {$task->assignee->name}." : '.'));

        return back();
    }

    public function update(TaskRequest $request, Task $task, SaveTask $save): RedirectResponse
    {
        $save->update($task, $request->validated(), $request->deadline(), $request->user());
        $this->toast('Task saved.');

        return back();
    }

    /** Tick a task done, start it, or reopen it. */
    public function status(Request $request, Task $task, SaveTask $save): RedirectResponse
    {
        Gate::authorize('update', $task);
        $data = $request->validate(['status' => ['required', Rule::enum(TaskStatus::class)]]);
        $save->setStatus($task, TaskStatus::from($data['status']), $request->user());

        $this->toast(match ($task->status) {
            TaskStatus::Done => 'Task done.',
            TaskStatus::InProgress => 'Task started.',
            TaskStatus::Todo => 'Task reopened.',
        });

        return back();
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);
        $task->delete();
        $this->toast('Task deleted.');

        return back();
    }

    /** For the badge in the menu: my open tasks due by the end of today. */
    public static function dueCount(User $user): int
    {
        return Task::query()
            ->where('assigned_to', $user->id)
            ->open()
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now(CurrentCompany::timezone())->endOfDay()->utc())
            ->withinProjectsOf($user)
            ->inProject(CurrentProject::id())
            ->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Task>
     */
    private function filtered(User $user, array $filters): Builder
    {
        return Task::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->when($filters['priority'] ?? null, fn (Builder $q, string $p) => $q->where('priority', $p))
            ->when($filters['assignee'] ?? null, function (Builder $q, string $assignee) use ($user): void {
                match ($assignee) {
                    'me' => $q->where('assigned_to', $user->id),
                    'by_me' => $q->where('created_by', $user->id)->where('assigned_to', '!=', $user->id),
                    default => $q->where('assigned_to', (int) $assignee),
                };
            })
            ->when($filters['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like)
                    ->orWhereHas('lead', fn (Builder $l) => $l->where('name', 'like', $like))
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like))
                    ->orWhereHas('property', fn (Builder $p) => $p->where('name', 'like', $like)->orWhere('reference', 'like', $like)));
            });
    }
}
