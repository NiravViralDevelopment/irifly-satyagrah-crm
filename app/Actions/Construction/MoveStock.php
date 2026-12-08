<?php

namespace App\Actions\Construction;

use App\Enums\StockMovementKind;
use App\Models\Material;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Quantity;
use App\Support\StockLedger;
use Illuminate\Support\Facades\DB;

/**
 * Stock coming onto a site and going out to the work.
 *
 * Material leaves at the weighted average of what is in hand, worked out when
 * the movement is recorded and stored on it. Stock in hand is then the
 * quantities added up and its worth the amounts added up.
 */
final class MoveStock
{
    /**
     * What a project holds of one material: thousandths in hand and its worth
     * in paise.
     *
     * @return array{inHand: int, value: int}
     */
    public function position(int $projectId, int $materialId): array
    {
        $held = StockMovement::query()
            ->where('project_id', $projectId)
            ->where('material_id', $materialId);

        return [
            'inHand' => (int) (clone $held)->sum('quantity'),
            'value' => max(0, (int) (clone $held)->sum('amount')),
        ];
    }

    /**
     * Record a movement. `$data['quantity']` is always the size of the
     * movement, never its sign: the kind decides which way stock goes. An
     * adjustment is the exception, where a minus sign means a shortfall found
     * at a stocktake.
     *
     * @param  array<string, mixed>  $data
     */
    public function record(array $data, User $by): StockMovement
    {
        return DB::transaction(function () use ($data, $by): StockMovement {
            $kind = $data['kind'] instanceof StockMovementKind
                ? $data['kind']
                : StockMovementKind::from((string) $data['kind']);

            $projectId = (int) $data['project_id'];
            $materialId = (int) $data['material_id'];
            $entered = (int) $data['quantity'];

            $quantity = $kind === StockMovementKind::Adjustment
                ? $entered
                : abs($entered) * $kind->direction();

            [$quantity, $rate, $amount] = $this->value($kind, $projectId, $materialId, $quantity, $data);

            $movement = new StockMovement([
                'project_id' => $projectId,
                'material_id' => $materialId,
                'kind' => $kind,
                'quantity' => $quantity,
                'rate' => $rate,
                'amount' => $amount,
                'happened_on' => $data['happened_on'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'milestone_id' => $data['milestone_id'] ?? null,
                'party_id' => $data['party_id'] ?? null,
                'issued_to' => $data['issued_to'] ?? null,
                'challan' => $data['challan'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $by->id,
            ]);
            $movement->company_id = $by->company_id;
            $movement->save();

            if ($kind === StockMovementKind::Receipt && $rate > 0) {
                // The last price paid becomes the price the next order starts from.
                Material::query()->whereKey($materialId)->update(['rate' => $rate]);
            }

            return $movement;
        });
    }

    /**
     * Take a movement back out. Entries made in error only: later movements
     * were valued against this one, so their stored amounts stand and the
     * balance stays consistent with the history that remains.
     */
    public function remove(StockMovement $movement): void
    {
        DB::transaction(function () use ($movement): void {
            if ($movement->purchase_order_id !== null) {
                app(ReceivePurchaseOrder::class)->unreceive($movement);
            }

            $movement->delete();
        });
    }

    /**
     * The quantity, rate and signed amount to store.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: int, 1: int, 2: int}
     */
    private function value(StockMovementKind $kind, int $projectId, int $materialId, int $quantity, array $data): array
    {
        $given = isset($data['rate']) ? (int) $data['rate'] : 0;

        // Coming in at a known price: a delivery, priced on its bill.
        if ($kind === StockMovementKind::Receipt) {
            $rate = $given > 0 ? $given : $this->fallbackRate($materialId);

            return [$quantity, $rate, intdiv($rate * $quantity, Quantity::SCALE)];
        }

        $position = $this->position($projectId, $materialId);

        // Going out, or coming back: at what the stock in hand is worth.
        if ($quantity < 0) {
            $out = StockLedger::valueOut($position['inHand'], $position['value'], -$quantity);

            return [$quantity, StockLedger::rate($position['inHand'], $position['value']), -$out];
        }

        $rate = StockLedger::rate($position['inHand'], $position['value']);

        if ($rate === 0) {
            $rate = $given > 0 ? $given : $this->fallbackRate($materialId);
        }

        return [$quantity, $rate, intdiv($rate * $quantity, Quantity::SCALE)];
    }

    /** Nothing in hand to price against: fall back to the material's usual rate. */
    private function fallbackRate(int $materialId): int
    {
        return (int) (Material::query()->whereKey($materialId)->value('rate') ?? 0);
    }
}
