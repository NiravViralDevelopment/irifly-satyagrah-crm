<?php

namespace App\Actions\Platform;

use App\Enums\BillingCycle;
use App\Models\Payment;
use App\Models\Plan;
use App\Support\Platform;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Prices, GST and payment numbers. */
final class PaymentQuote
{
    /**
     * @return array{amount: int, gst_percent: float, gst_amount: int, total: int, months: int}
     */
    public static function for(Plan $plan, BillingCycle $cycle, int $periods = 1): array
    {
        $price = $plan->priceFor($cycle);

        if ($price === null) {
            throw new InvalidArgumentException("{$plan->name} is not sold {$cycle->value}.");
        }

        return self::fromAmount($price * $periods) + ['months' => $cycle->months() * $periods];
    }

    /**
     * @return array{amount: int, gst_percent: float, gst_amount: int, total: int}
     */
    public static function fromAmount(int $amount): array
    {
        $percent = Platform::gstPercent();
        $gst = (int) round($amount * $percent / 100);

        return ['amount' => $amount, 'gst_percent' => $percent, 'gst_amount' => $gst, 'total' => $amount + $gst];
    }

    /** IRF-2026-0001, numbered across the platform within each year. Call inside a transaction. */
    public static function nextReference(): string
    {
        $prefix = (Platform::get('invoice_prefix') ?: 'IRF').'-'.now()->format('Y').'-';
        $last = Payment::query()->where('reference', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('reference')->value('reference');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        do {
            $reference = $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            $n++;
        } while (Payment::query()->where('reference', $reference)->exists());

        return $reference;
    }

    /** Runs $work in a transaction; kept here so payment numbering always runs inside one. */
    public static function transaction(callable $work): mixed
    {
        return DB::transaction($work);
    }
}
