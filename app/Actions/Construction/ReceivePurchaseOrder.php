<?php

namespace App\Actions\Construction;

use App\Enums\StockMovementKind;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Taking delivery against an order: each material that arrived becomes a
 * receipt on the site's stock, the order's lines record what has come, and the
 * order moves to part received or received on its own.
 */
final class ReceivePurchaseOrder
{
    public function __construct(
        private readonly MoveStock $stock,
        private readonly SavePurchaseOrder $orders,
    ) {}

    /**
     * @param  list<array{item_id: int, quantity: int}>  $lines  what arrived, by order line
     * @param  array<string, mixed>  $details  happened_on, challan, notes
     * @return int  how many materials were taken in
     */
    public function receive(PurchaseOrder $order, array $lines, array $details, User $by): int
    {
        if (! $order->status->canReceive()) {
            throw new RuntimeException('Deliveries can only be taken against an order that has been sent.');
        }

        return DB::transaction(function () use ($order, $lines, $details, $by): int {
            $items = $order->items()->get()->keyBy('id');
            $taken = 0;

            foreach ($lines as $line) {
                $item = $items->get((int) $line['item_id']);
                $quantity = (int) $line['quantity'];

                if (! $item instanceof PurchaseOrderItem || $quantity <= 0) {
                    continue;
                }

                // Never take in more than the line still has outstanding.
                $quantity = min($quantity, $item->pending());

                if ($quantity <= 0) {
                    continue;
                }

                $this->stock->record([
                    'project_id' => $order->project_id,
                    'material_id' => $item->material_id,
                    'kind' => StockMovementKind::Receipt,
                    'quantity' => $quantity,
                    'rate' => $item->rate,
                    'happened_on' => $details['happened_on'],
                    'purchase_order_id' => $order->id,
                    'party_id' => $order->vendor_id,
                    'challan' => $details['challan'] ?? null,
                    'notes' => $details['notes'] ?? null,
                ], $by);

                $item->received += $quantity;
                $item->save();
                $taken++;
            }

            if ($taken > 0) {
                $this->orders->retotal($order->refresh());
            }

            return $taken;
        });
    }

    /**
     * A receipt is being removed: take what it brought back off its order line,
     * and move the order's status with it.
     */
    public function unreceive(StockMovement $movement): void
    {
        if ($movement->purchase_order_id === null || $movement->kind !== StockMovementKind::Receipt) {
            return;
        }

        $item = PurchaseOrderItem::query()
            ->where('purchase_order_id', $movement->purchase_order_id)
            ->where('material_id', $movement->material_id)
            ->first();

        if ($item instanceof PurchaseOrderItem) {
            $item->received = max(0, $item->received - $movement->quantity);
            $item->save();
        }

        $order = PurchaseOrder::query()->whereKey($movement->purchase_order_id)->first();

        if ($order instanceof PurchaseOrder) {
            $this->orders->retotal($order);
        }
    }
}
