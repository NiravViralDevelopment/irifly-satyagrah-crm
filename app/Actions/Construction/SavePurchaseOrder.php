<?php

namespace App\Actions\Construction;

use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Support\Quantity;
use App\Support\References;
use Illuminate\Support\Facades\DB;

/**
 * Orders placed with vendors. The lines decide the order's totals, so a line
 * can never disagree with the figure at the bottom.
 */
final class SavePurchaseOrder
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $by): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $by): PurchaseOrder {
            $order = new PurchaseOrder;
            $order->company_id = $by->company_id;
            $order->created_by = $by->id;
            $order->reference = References::next(PurchaseOrder::class, $by->company_id, 'PO');
            // A new model does not carry the column's database default, and
            // retotal() reads the status, so a new order starts as a draft here.
            $order->status = PurchaseOrderStatus::Draft;
            $this->fill($order, $data);
            $order->save();

            $this->setItems($order, $this->lines($data));

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PurchaseOrder $order, array $data, User $by): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $data, $by): PurchaseOrder {
            $this->fill($order, $data);
            $order->save();

            if (array_key_exists('items', $data)) {
                $this->setItems($order, $this->lines($data));
            } else {
                $this->retotal($order);
            }

            return $order;
        });
    }

    /** Send an order to its vendor, so deliveries can be taken against it. */
    public function send(PurchaseOrder $order): PurchaseOrder
    {
        if ($order->status === PurchaseOrderStatus::Draft) {
            $order->status = PurchaseOrderStatus::Sent;
            $order->save();
        }

        return $order;
    }

    /**
     * Cancel an order. What has already been delivered stays on the site's
     * stock: it arrived, whatever happened to the order afterwards.
     */
    public function cancel(PurchaseOrder $order): PurchaseOrder
    {
        $order->status = PurchaseOrderStatus::Cancelled;
        $order->save();

        return $order;
    }

    /**
     * Replace an order's lines.
     *
     * @param  list<array<string, mixed>>  $lines
     */
    public function setItems(PurchaseOrder $order, array $lines): void
    {
        DB::transaction(function () use ($order, $lines): void {
            $received = PurchaseOrderItem::query()
                ->where('purchase_order_id', $order->id)
                ->pluck('received', 'material_id');

            PurchaseOrderItem::query()->where('purchase_order_id', $order->id)->delete();

            foreach ($lines as $position => $line) {
                $materialId = (int) $line['material_id'];
                $quantity = (int) $line['quantity'];
                $rate = (int) $line['rate'];

                $item = new PurchaseOrderItem([
                    'purchase_order_id' => $order->id,
                    'material_id' => $materialId,
                    'quantity' => $quantity,
                    // What already arrived against this material stays counted.
                    'received' => (int) ($received[$materialId] ?? 0),
                    'rate' => $rate,
                    'amount' => intdiv($rate * $quantity, Quantity::SCALE),
                    'note' => $line['note'] ?? null,
                    'position' => $position,
                ]);
                $item->company_id = $order->company_id;
                $item->save();
            }

            $order->load('items');
            $this->retotal($order);
        });
    }

    /** Add the lines up again and move the order's status to match. */
    public function retotal(PurchaseOrder $order): void
    {
        $items = $order->items()->get();

        $order->items_total = (int) $items->sum('amount');
        $order->total = $order->items_total + $order->tax + $order->other_charges;

        if ($order->status->canReceive()) {
            $ordered = (int) $items->sum('quantity');
            $delivered = (int) $items->sum('received');

            $order->status = match (true) {
                $items->isEmpty() => $order->status,
                $delivered <= 0 => PurchaseOrderStatus::Sent,
                $delivered >= $ordered => PurchaseOrderStatus::Received,
                default => PurchaseOrderStatus::PartReceived,
            };
        }

        $order->save();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function lines(array $data): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = is_array($data['items'] ?? null) ? array_values($data['items']) : [];

        return $items;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(PurchaseOrder $order, array $data): void
    {
        foreach ([
            'project_id', 'vendor_id', 'ordered_on', 'expected_on',
            'tax', 'other_charges', 'delivery_to', 'terms', 'notes',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $order->{$field} = $data[$field];
            }
        }

        if (array_key_exists('status', $data) && $data['status'] !== null) {
            $order->status = $data['status'] instanceof PurchaseOrderStatus
                ? $data['status']
                : PurchaseOrderStatus::from((string) $data['status']);
        }
    }
}
