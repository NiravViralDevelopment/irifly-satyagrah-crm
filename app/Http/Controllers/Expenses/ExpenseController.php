<?php

namespace App\Http\Controllers\Expenses;

use App\Actions\Expenses\SaveExpense;
use App\Enums\ExpenseCategory;
use App\Enums\ExpenseStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\ExpensePresenter;
use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use App\Models\Project;
use App\Models\User;
use App\Reports\Csv;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\ProjectNames;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Office and sales expenses, month by month: what was spent, on what, and
 * which claims are waiting for a manager.
 */
class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $this->filters($request);
        [$from, $to] = $this->range($filters['month']);

        $base = fn (): Builder => $this->filtered($user, $filters, $from, $to);
        $page = $base()->with(['creator', 'reviewer'])->latest('spent_on')->latest('id')->paginate(50)->withQueryString();

        // The month's picture, before the category and status filters.
        $month = fn (): Builder => Expense::query()->visibleTo($user)->inProject(CurrentProject::id())
            ->whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to);
        $approved = $month()->where('status', ExpenseStatus::Approved);
        [$prevFrom, $prevTo] = $this->range(CarbonImmutable::parse($from)->subMonthNoOverflow()->format('Y-m'));

        $byCategory = $month()->where('status', ExpenseStatus::Approved)
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as entries')
            ->groupBy('category')->orderByDesc('total')->get()
            ->map(fn (Expense $row): array => [
                'value' => $row->category->value,
                'label' => $row->category->label(),
                'total' => (int) $row->getAttribute('total'),
                'entries' => (int) $row->getAttribute('entries'),
            ])->values()->all();

        return Inertia::render('expenses/index', [
            'expenses' => [
                'data' => array_map(fn (Expense $e): array => ExpensePresenter::summary($e, $user), $page->items()),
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
            'summary' => [
                'approved' => (int) $approved->sum('amount'),
                'previous' => (int) Expense::query()->visibleTo($user)->inProject(CurrentProject::id())
                    ->where('status', ExpenseStatus::Approved)
                    ->whereDate('spent_on', '>=', $prevFrom)->whereDate('spent_on', '<=', $prevTo)->sum('amount'),
                'pending' => (int) $month()->where('status', ExpenseStatus::Pending)->sum('amount'),
                'pendingCount' => $month()->where('status', ExpenseStatus::Pending)->count(),
                'waitingAnyMonth' => $user->canManageLeads()
                    ? Expense::query()->visibleTo($user)->inProject(CurrentProject::id())->where('status', ExpenseStatus::Pending)->count()
                    : 0,
                'byCategory' => $byCategory,
            ],
            'filters' => $filters,
            'projects' => Project::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Project $p): array => ['value' => (string) $p->id, 'label' => $p->name])->all(),
            'defaultProjectId' => CurrentProject::id(),
            'options' => ExpensePresenter::options(),
            'can' => ['review' => $user->canManageLeads()],
        ]);
    }

    public function store(ExpenseRequest $request, SaveExpense $save): RedirectResponse
    {
        try {
            $expense = $save->create($request->expenseData(), $request->user(), $request->receipt());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['receipt' => $e->getMessage()]);
        }

        $this->toast($expense->status === ExpenseStatus::Pending
            ? "{$expense->reference} sent for approval."
            : "{$expense->reference} recorded.");

        return back();
    }

    public function update(ExpenseRequest $request, Expense $expense, SaveExpense $save): RedirectResponse
    {
        try {
            $save->update($expense, $request->expenseData(), $request->user(), $request->receipt(), (bool) $request->validated('remove_receipt'));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['receipt' => $e->getMessage()]);
        }

        $this->toast("{$expense->reference} saved.");

        return back();
    }

    public function review(Request $request, Expense $expense, SaveExpense $save): RedirectResponse
    {
        Gate::authorize('review', $expense);

        $data = $request->validate([
            'decision' => ['required', Rule::in([ExpenseStatus::Approved->value, ExpenseStatus::Rejected->value])],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $save->review($expense, $request->user(), ExpenseStatus::from($data['decision']), $data['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['note' => $e->getMessage()]);
        }

        $this->toast($data['decision'] === ExpenseStatus::Approved->value ? "{$expense->reference} approved." : "{$expense->reference} rejected.");

        return back();
    }

    public function receipt(Expense $expense): StreamedResponse
    {
        Gate::authorize('view', $expense);
        $disk = Storage::disk(SaveExpense::DISK);
        abort_if($expense->receipt_path === null || ! $disk->exists($expense->receipt_path), 404);

        return $disk->response($expense->receipt_path, $expense->receipt_name, [
            'Content-Type' => $expense->receipt_mime ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Expense $expense, SaveExpense $save): RedirectResponse
    {
        Gate::authorize('delete', $expense);
        $save->delete($expense);
        $this->toast("{$expense->reference} removed.");

        return back();
    }

    /** The list as it is filtered on screen, as a spreadsheet. */
    public function export(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $this->filters($request);
        [$from, $to] = $this->range($filters['month']);

        $rows = [];

        foreach ($this->filtered($user, $filters, $from, $to)->with('creator')->orderBy('spent_on')->orderBy('id')->get() as $e) {
            $rows[] = [
                $e->reference,
                $e->spent_on->format('d/m/Y'),
                $e->category->label(),
                Csv::cell($e->title),
                Csv::cell((string) $e->paid_to),
                Csv::rupees($e->amount),
                $e->paid_mode?->label() ?? '',
                Csv::cell((string) $e->bill_number),
                ProjectNames::ref($e->project_id)['name'] ?? '',
                $e->status->label(),
                $e->creator?->name ?? '',
            ];
        }

        return Csv::download(
            'expenses-'.($filters['month'] ?: 'all').'.csv',
            ['Reference', 'Date', 'Category', 'What for', 'Paid to', 'Amount (Rs)', 'Paid by', 'Bill number', 'Project', 'Status', 'Recorded by'],
            $rows,
        );
    }

    /**
     * @return array{month: string, q: string, category: string, status: string}
     */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'month' => ['nullable', 'string', 'regex:/^(\d{4}-(0[1-9]|1[0-2])|all)$/'],
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::enum(ExpenseCategory::class)],
            'status' => ['nullable', Rule::enum(ExpenseStatus::class)],
        ]);

        return [
            'month' => $data['month'] ?? now(CurrentCompany::timezone())->format('Y-m'),
            'q' => $data['q'] ?? '',
            'category' => $data['category'] ?? '',
            'status' => $data['status'] ?? '',
        ];
    }

    /**
     * First and last day of a "2026-12" month, or a wide range for "all".
     *
     * @return array{0: string, 1: string}
     */
    private function range(string $month): array
    {
        if ($month === 'all') {
            return ['2000-01-01', '2099-12-31'];
        }

        $start = CarbonImmutable::parse($month.'-01', CurrentCompany::timezone())->startOfMonth();

        return [$start->toDateString(), $start->endOfMonth()->toDateString()];
    }

    /**
     * @param  array<string, string>  $filters
     * @return Builder<Expense>
     */
    private function filtered(User $user, array $filters, string $from, string $to): Builder
    {
        return Expense::query()
            ->visibleTo($user)
            ->inProject(CurrentProject::id())
            ->filter(['q' => $filters['q'], 'category' => $filters['category'], 'status' => $filters['status'], 'from' => $from, 'to' => $to]);
    }
}
