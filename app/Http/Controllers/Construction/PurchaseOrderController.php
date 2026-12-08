<?php

namespace App\Http\Controllers\Construction;

use App\Actions\Construction\ReceivePurchaseOrder;
use App\Actions\Construction\SavePurchaseOrder;
use App\Enums\PurchaseOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\MaterialPresenter;
use App\Http\Requests\PurchaseOrderRequest;
use App\Http\Requests\ReceiveDeliveryRequest;
use App\Models\ConstructionParty;
use App\Models\PurchaseOrder;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Purchasing (modules 95 and 96): orders placed with vendors, and the
 * deliveries taken against them.
 */
class PurchaseOrderController extends Controller
{
    public const PER_PAGE = 20;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = CarbonImmutable::now(CurrentCompany::timezone())->toDateString();
        $projectId = CurrentProject::id();

        $filters = array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'string'],
            'vendor_id' => ['nullable', 'string'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]), fn ($v): bool => $v !== null && $v !== '');

        $base = PurchaseOrder::query()->withinProjectsOf($user)->inProject($projectId);

        $orders = (clone $base)
            ->filter($filters)
            ->with(['vendor', 'items.material'])
            ->orderByDesc('ordered_on')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $open = (clone $base)->open()->get(['id', 'status', 'expected_on', 'total']);

        return Inertia::render('construction/purchases', [
            'scope' => CurrentProject::get()?->name,
            'orders' => [
                'data' => array_map(fn (PurchaseOrder $o): array => MaterialPresenter::order($o, $today), $orders->items()),
                'meta' => [
                    'currentPage' => $orders->currentPage(),
                    'lastPage' => $orders->lastPage(),
                    'perPage' => $orders->perPage(),
                    'total' => $orders->total(),
                    'from' => $orders->firstItem(),
                    'to' => $orders->lastItem(),
                ],
                'links' => ['prev' => $orders->previousPageUrl(), 'next' => $orders->nextPageUrl()],
            ],
            'summary' => [
                'open' => $open->count(),
                'openValue' => (int) $open->sum('total'),
                'overdue' => $open->filter(fn (PurchaseOrder $o): bool => $o->isOverdue($today))->count(),
                'orderedThisMonth' => (int) (clone $base)
                    ->whereDate('ordered_on', '>=', CarbonImmutable::parse($today)->startOfMonth()->toDateString())
                    ->where('status', '!=', PurchaseOrderStatus::Cancelled)
                    ->sum('total'),
            ],
            'filters' => (object) $filters,
            'projects' => MilestoneController::projectChoices($user),
            'vendors' => self::vendorChoices(),
            'materials' => MaterialController::choices($user, $projectId),
            'options' => MaterialPresenter::options(),
            'defaultProjectId' => $projectId,
            'today' => $today,
            'can' => ['manage' => $user->canManageConstruction()],
        ]);
    }

    public function store(PurchaseOrderRequest $request, SavePurchaseOrder $save): RedirectResponse
    {
        $order = $save->create($request->orderData(), $request->user());
        $this->toast("Order {$order->reference} created.");

        return back();
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $order, SavePurchaseOrder $save): RedirectResponse
    {
        if ($order->status === PurchaseOrderStatus::Cancelled) {
            return back()->withErrors(['status' => 'A cancelled order cannot be changed.']);
        }

        $save->update($order, $request->orderData(), $request->user());
        $this->toast("Order {$order->reference} saved.");

        return back();
    }

    public function send(Request $request, PurchaseOrder $order, SavePurchaseOrder $save): RedirectResponse
    {
        Gate::authorize('manageConstruction');

        if ($order->items()->count() === 0) {
            return back()->withErrors(['items' => 'Add a material before sending the order.']);
        }

        $save->send($order);
        $this->toast("Order {$order->reference} is with the vendor. Deliveries can now be taken against it.");

        return back();
    }

    public function cancel(Request $request, PurchaseOrder $order, SavePurchaseOrder $save): RedirectResponse
    {
        Gate::authorize('manageConstruction');
        $save->cancel($order);
        $this->toast("Order {$order->reference} cancelled. Anything already delivered stays on the site's stock.");

        return back();
    }

    public function receive(ReceiveDeliveryRequest $request, PurchaseOrder $order, ReceivePurchaseOrder $receive): RedirectResponse
    {
        $lines = $request->lines();

        if ($lines === []) {
            return back()->withErrors(['lines' => 'Enter what arrived against at least one material.']);
        }

        try {
            $taken = $receive->receive($order, $lines, $request->validated(), $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['lines' => $e->getMessage()]);
        }

        if ($taken === 0) {
            return back()->withErrors(['lines' => 'Everything on this order has already been delivered.']);
        }

        $order->refresh();
        $this->toast($order->status === PurchaseOrderStatus::Received
            ? "Order {$order->reference} is fully delivered and on site."
            : "Delivery taken in against {$order->reference}.");

        return back();
    }

    public function destroy(Request $request, PurchaseOrder $order): RedirectResponse
    {
        Gate::authorize('manageConstruction');

        if ($order->movements()->exists()) {
            return back()->withErrors(['order' => 'This order has deliveries against it. Cancel it instead of removing it.']);
        }

        $reference = $order->reference;
        $order->items()->delete();
        $order->delete();
        $this->toast("Order {$reference} removed.");

        return back();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function vendorChoices(): array
    {
        return array_values(ConstructionParty::query()
            ->where('kind', 'vendor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (ConstructionParty $p): array => ['value' => (string) $p->id, 'label' => $p->name])
            ->all());
    }
}
