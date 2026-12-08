<?php

namespace App\Http\Controllers\Construction;

use App\Http\Controllers\Controller;
use App\Http\Presenters\ConstructionPresenter;
use App\Http\Requests\LabourEntryRequest;
use App\Http\Requests\SiteExpenseRequest;
use App\Models\ConstructionMilestone;
use App\Models\ConstructionParty;
use App\Models\LabourEntry;
use App\Models\SiteExpense;
use App\Models\User;
use App\Support\CurrentProject;
use App\Support\References;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The site log (modules 92 and 99): a day's labour, and money spent on site.
 * Both are kept on one page because they are filled in the same way, from the
 * same day's paperwork.
 */
class SiteLogController extends Controller
{
    public const PER_PAGE = 30;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $projectId = CurrentProject::id();

        $filters = array_filter($request->validate([
            'tab' => ['nullable', 'string', Rule::in(['labour', 'expenses'])],
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string'],
            'party_id' => ['nullable', 'string'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]), fn ($v): bool => $v !== null && $v !== '');

        $labourBase = LabourEntry::query()->withinProjectsOf($user)->inProject($projectId);
        $expenseBase = SiteExpense::query()->withinProjectsOf($user)->inProject($projectId);

        $labour = (clone $labourBase)
            ->when($filters['from'] ?? null, fn ($q, string $v) => $q->whereDate('worked_on', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, string $v) => $q->whereDate('worked_on', '<=', $v))
            ->with(['contractor', 'milestone'])
            ->orderByDesc('worked_on')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'labourPage')
            ->withQueryString();

        $expenses = (clone $expenseBase)->filter($filters)
            ->with(['party', 'milestone'])
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'expensePage')
            ->withQueryString();

        return Inertia::render('construction/log', [
            'scope' => CurrentProject::get()?->name,
            'tab' => $filters['tab'] ?? 'labour',
            'labour' => [
                'data' => array_map(ConstructionPresenter::labour(...), $labour->items()),
                'meta' => [
                    'currentPage' => $labour->currentPage(),
                    'lastPage' => $labour->lastPage(),
                    'perPage' => $labour->perPage(),
                    'total' => $labour->total(),
                    'from' => $labour->firstItem(),
                    'to' => $labour->lastItem(),
                ],
                'links' => ['prev' => $labour->previousPageUrl(), 'next' => $labour->nextPageUrl()],
            ],
            'expenses' => [
                'data' => array_map(ConstructionPresenter::expense(...), $expenses->items()),
                'meta' => [
                    'currentPage' => $expenses->currentPage(),
                    'lastPage' => $expenses->lastPage(),
                    'perPage' => $expenses->perPage(),
                    'total' => $expenses->total(),
                    'from' => $expenses->firstItem(),
                    'to' => $expenses->lastItem(),
                ],
                'links' => ['prev' => $expenses->previousPageUrl(), 'next' => $expenses->nextPageUrl()],
            ],
            'totals' => [
                'labourCost' => (int) (clone $labourBase)->sum('amount'),
                'labourDays' => (int) (clone $labourBase)->sum('skilled') + (int) (clone $labourBase)->sum('unskilled'),
                'spend' => (int) (clone $expenseBase)->sum('amount'),
            ],
            'filters' => (object) $filters,
            'projects' => MilestoneController::projectChoices($user),
            'contractors' => MilestoneController::contractorChoices($user),
            'parties' => self::partyChoices(),
            'milestones' => self::milestoneChoices($user, $projectId),
            'options' => ConstructionPresenter::options(),
            'defaultProjectId' => $projectId,
            'can' => ['manage' => $user->canManageConstruction()],
        ]);
    }

    public function storeLabour(LabourEntryRequest $request): RedirectResponse
    {
        $data = $request->labourData();
        $entry = new LabourEntry($data);
        $entry->company_id = $request->user()->company_id;
        $entry->created_by = $request->user()->id;
        $entry->amount = LabourEntry::costOf(
            (int) $data['skilled'],
            (int) $data['skilled_rate'],
            (int) $data['unskilled'],
            (int) $data['unskilled_rate'],
        );
        $entry->save();

        $this->toast('Labour recorded.');

        return back();
    }

    public function updateLabour(LabourEntryRequest $request, LabourEntry $labour): RedirectResponse
    {
        $data = $request->labourData();
        $labour->fill($data);
        $labour->amount = LabourEntry::costOf(
            (int) $data['skilled'],
            (int) $data['skilled_rate'],
            (int) $data['unskilled'],
            (int) $data['unskilled_rate'],
        );
        $labour->save();

        $this->toast('Labour saved.');

        return back();
    }

    public function destroyLabour(Request $request, LabourEntry $labour): RedirectResponse
    {
        Gate::authorize('manageConstruction');
        $labour->delete();
        $this->toast('Labour entry removed.');

        return back();
    }

    public function storeExpense(SiteExpenseRequest $request): RedirectResponse
    {
        $expense = new SiteExpense($request->expenseData());
        $expense->company_id = $request->user()->company_id;
        $expense->created_by = $request->user()->id;
        $expense->reference = References::next(SiteExpense::class, $request->user()->company_id, 'SEX');
        $expense->save();

        $this->toast("Expense {$expense->reference} recorded.");

        return back();
    }

    public function updateExpense(SiteExpenseRequest $request, SiteExpense $expense): RedirectResponse
    {
        $expense->fill($request->expenseData())->save();
        $this->toast('Expense saved.');

        return back();
    }

    public function destroyExpense(Request $request, SiteExpense $expense): RedirectResponse
    {
        Gate::authorize('manageConstruction');
        $reference = $expense->reference;
        $expense->delete();
        $this->toast("Expense {$reference} removed.");

        return back();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function partyChoices(): array
    {
        return array_values(ConstructionParty::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'kind'])
            ->map(fn (ConstructionParty $p): array => [
                'value' => (string) $p->id,
                'label' => "{$p->name}, ".mb_strtolower($p->kind->label()),
            ])
            ->all());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function milestoneChoices(User $user, ?int $projectId): array
    {
        return array_values(ConstructionMilestone::query()
            ->withinProjectsOf($user)
            ->inProject($projectId)
            ->inOrder()
            ->get(['id', 'name'])
            ->map(fn (ConstructionMilestone $m): array => ['value' => (string) $m->id, 'label' => $m->name])
            ->all());
    }
}
