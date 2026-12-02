<?php

namespace App\Actions\Cash;

use App\Enums\KhataEntryType;
use App\Enums\PaymentMethod;
use App\Models\CashClosing;
use App\Models\KhataEntry;
use Carbon\CarbonInterface;

/**
 * Figures that come from the system rather than the count: the opening float and khata cash received.
 */
class CashClosingCalculator
{
    /**
     * Cash left in the shop at the end of the most recent earlier day.
     */
    public function openingFloat(CarbonInterface $date): float
    {
        return (float) (CashClosing::query()
            ->whereDate('closing_date', '<', $date->toDateString())
            ->orderByDesc('closing_date')
            ->value('kept_in_shop') ?? 0);
    }

    /**
     * Cash khata payments received that day (they are in the drawer but are not sales).
     */
    public function khataCashReceived(CarbonInterface $date): float
    {
        return (float) KhataEntry::query()
            ->where('type', KhataEntryType::Payment)
            ->where('payment_method', PaymentMethod::Cash)
            ->whereDate('entry_date', $date->toDateString())
            ->sum('amount');
    }

    /**
     * @param  array<int, int>  $counts  denomination => number of notes
     * @return array{counted_total: float, opening_float: float, khata_cash_received: float, gross_sales: float}
     */
    public function figures(CarbonInterface $date, array $counts, float $coins): array
    {
        $counted = $coins;

        foreach ($counts as $denomination => $count) {
            $counted += $denomination * $count;
        }

        $openingFloat = $this->openingFloat($date);
        $khataCash = $this->khataCashReceived($date);

        return [
            'counted_total' => round($counted, 2),
            'opening_float' => round($openingFloat, 2),
            'khata_cash_received' => round($khataCash, 2),
            'gross_sales' => round($counted - $openingFloat - $khataCash, 2),
        ];
    }
}
