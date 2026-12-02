<?php

namespace App\Actions\Cash;

use App\Models\CashClosing;
use App\Models\Setting;
use Carbon\CarbonInterface;

/**
 * Daily sales and savings for a date range.
 */
class CashReport
{
    /**
     * @return array{from: string, to: string, days: int, total_sales: float, average_daily_sales: float, total_taken_home: float, savings_to_date: float, khata_cash_received: float}
     */
    public function handle(CarbonInterface $from, CarbonInterface $to): array
    {
        $range = CashClosing::query()
            ->whereDate('closing_date', '>=', $from->toDateString())
            ->whereDate('closing_date', '<=', $to->toDateString());

        $days = (clone $range)->count();
        $sales = (float) (clone $range)->sum('gross_sales');

        $savingsToDate = (float) Setting::value('opening_savings')
            + (float) CashClosing::query()->whereDate('closing_date', '<=', $to->toDateString())->sum('taken_home');

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'days' => $days,
            'total_sales' => round($sales, 2),
            'average_daily_sales' => $days > 0 ? round($sales / $days, 2) : 0.0,
            'total_taken_home' => round((float) (clone $range)->sum('taken_home'), 2),
            'savings_to_date' => round($savingsToDate, 2),
            'khata_cash_received' => round((float) (clone $range)->sum('khata_cash_received'), 2),
        ];
    }
}
