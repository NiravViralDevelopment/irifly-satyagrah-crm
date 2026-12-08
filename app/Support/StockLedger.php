<?php

namespace App\Support;

use App\Enums\StockMovementKind;

/**
 * Stock in hand and what it is worth.
 *
 * Every movement carries its own value, worked out when it is recorded, so
 * stock in hand is the quantities added up and its worth is the amounts added
 * up: plain sums a database can do, and a history that always explains the
 * balance.
 *
 * Material leaves at the weighted average of what is in hand, the usual way of
 * costing site stock: 100 bags at Rs 400 and 100 at Rs 420 means every bag
 * issued costs Rs 410.
 *
 * Quantities are thousandths of a unit; rates and amounts are paise.
 */
final class StockLedger
{
    /**
     * What it costs to take `$quantity` thousandths out of stock worth
     * `$value` paise, of which `$onHand` thousandths remain.
     *
     * Taking everything out takes the whole value with it, so no rounding dust
     * is left behind.
     */
    public static function valueOut(int $onHand, int $value, int $quantity): int
    {
        if ($quantity <= 0 || $onHand <= 0 || $value <= 0) {
            return 0;
        }

        if ($quantity >= $onHand) {
            return $value;
        }

        return intdiv($value * $quantity, $onHand);
    }

    /** The average cost of a whole unit in hand, in paise. */
    public static function rate(int $onHand, int $value): int
    {
        if ($onHand <= 0 || $value <= 0) {
            return 0;
        }

        return intdiv($value * Quantity::SCALE, $onHand);
    }

    /**
     * Roll a material's movements up into its position.
     *
     * @param  list<array{kind: string, quantity: int, amount: int}>  $movements
     * @return array{inHand: int, value: int, rate: int, received: int, issued: int, returned: int, adjusted: int, receivedValue: int, issuedValue: int}
     */
    public static function of(array $movements): array
    {
        $inHand = 0;
        $value = 0;
        $received = 0;
        $issued = 0;
        $returned = 0;
        $adjusted = 0;
        $receivedValue = 0;
        $issuedValue = 0;

        foreach ($movements as $movement) {
            $quantity = (int) $movement['quantity'];
            $amount = (int) $movement['amount'];

            $inHand += $quantity;
            $value += $amount;

            $kind = StockMovementKind::tryFrom((string) $movement['kind']);

            if ($kind === StockMovementKind::Receipt) {
                $received += $quantity;
                $receivedValue += $amount;
            } elseif ($kind === StockMovementKind::Issue) {
                $issued += -$quantity;
                $issuedValue += -$amount;
            } elseif ($kind === StockMovementKind::Return_) {
                $returned += $quantity;
            } else {
                $adjusted += $quantity;
            }
        }

        // Nothing left means nothing left to value, whatever the rounding did.
        if ($inHand <= 0) {
            $value = 0;
        }

        return [
            'inHand' => $inHand,
            'value' => max(0, $value),
            'rate' => self::rate($inHand, $value),
            'received' => $received,
            'issued' => $issued,
            'returned' => $returned,
            'adjusted' => $adjusted,
            'receivedValue' => $receivedValue,
            'issuedValue' => $issuedValue,
        ];
    }

    /** Whether a material has fallen to or below the level it should be reordered at. */
    public static function isLow(int $inHand, int $reorderLevel): bool
    {
        return $reorderLevel > 0 && $inHand <= $reorderLevel;
    }
}
