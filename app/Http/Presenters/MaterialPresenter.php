<?php

namespace App\Http\Presenters;

use App\Enums\MaterialCategory;
use App\Enums\MaterialUnit;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementKind;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Support\ProjectNames;
use App\Support\StockLedger;

/**
 * Shapes materials, orders and stock for the React pages
 * (resources/js/types/crm.ts).
 *
 * Quantities leave as whole thousandths; the pages turn them into readable
 * numbers (resources/js/lib/construction.ts).
 */
final class MaterialPresenter
{
    /**
     * @param  array{inHand: int, value: int}|null  $position  what the site holds now
     * @return array<string, mixed>
     */
    public static function material(Material $m, ?array $position = null): array
    {
        return [
            'id' => $m->id,
            'name' => $m->name,
            'code' => $m->code,
            'unit' => ['value' => $m->unit->value, 'label' => $m->unit->label(), 'short' => $m->unit->short(), 'one' => $m->unit->one()],
            'category' => ['value' => $m->category->value, 'label' => $m->category->label()],
            'hsn' => $m->hsn,
            'rate' => $m->rate,
            'reorderLevel' => $m->reorder_level,
            'notes' => $m->notes,
            'isActive' => $m->is_active,
            'inHand' => $position['inHand'] ?? 0,
            'value' => $position['value'] ?? 0,
            'isLow' => StockLedger::isLow($position['inHand'] ?? 0, $m->reorder_level),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function order(PurchaseOrder $o, string $today): array
    {
        return [
            'id' => $o->id,
            'reference' => $o->reference,
            'status' => ['value' => $o->status->value, 'label' => $o->status->label(), 'tone' => $o->status->tone()],
            'orderedOn' => $o->ordered_on->toDateString(),
            'expectedOn' => $o->expected_on?->toDateString(),
            'isOverdue' => $o->isOverdue($today),
            'itemsTotal' => $o->items_total,
            'tax' => $o->tax,
            'otherCharges' => $o->other_charges,
            'total' => $o->total,
            'deliveryTo' => $o->delivery_to,
            'terms' => $o->terms,
            'notes' => $o->notes,
            'project' => ProjectNames::ref($o->project_id),
            'vendor' => $o->relationLoaded('vendor') && $o->vendor
                ? ['id' => $o->vendor->id, 'name' => $o->vendor->name]
                : null,
            'items' => $o->relationLoaded('items')
                ? array_values($o->items->map(self::item(...))->all())
                : [],
            'canReceive' => $o->status->canReceive(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function item(PurchaseOrderItem $i): array
    {
        $material = $i->relationLoaded('material') ? $i->material : null;

        return [
            'id' => $i->id,
            'materialId' => $i->material_id,
            'name' => $material->name ?? 'Removed material',
            'unit' => $material?->unit->short() ?? '',
            'quantity' => $i->quantity,
            'received' => $i->received,
            'pending' => $i->pending(),
            'rate' => $i->rate,
            'amount' => $i->amount,
            'note' => $i->note,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function movement(StockMovement $m): array
    {
        $material = $m->relationLoaded('material') ? $m->material : null;

        return [
            'id' => $m->id,
            'kind' => ['value' => $m->kind->value, 'label' => $m->kind->label(), 'tone' => $m->kind->tone()],
            'materialId' => $m->material_id,
            'material' => $material->name ?? 'Removed material',
            'unit' => $material?->unit->short() ?? '',
            'quantity' => $m->quantity,
            'rate' => $m->rate,
            'amount' => $m->amount,
            'happenedOn' => $m->happened_on->toDateString(),
            'challan' => $m->challan,
            'issuedTo' => $m->issued_to,
            'notes' => $m->notes,
            'project' => ProjectNames::ref($m->project_id),
            'order' => $m->relationLoaded('order') && $m->order
                ? ['id' => $m->order->id, 'reference' => $m->order->reference]
                : null,
            'milestone' => $m->relationLoaded('milestone') && $m->milestone
                ? ['id' => $m->milestone->id, 'name' => $m->milestone->name]
                : null,
            'party' => $m->relationLoaded('party') && $m->party
                ? ['id' => $m->party->id, 'name' => $m->party->name]
                : null,
        ];
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    public static function options(): array
    {
        return [
            'units' => MaterialUnit::options(),
            'materialCategories' => MaterialCategory::options(),
            'orderStatuses' => PurchaseOrderStatus::options(),
            'movementKinds' => StockMovementKind::options(),
        ];
    }
}
