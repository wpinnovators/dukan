<?php

namespace App\Actions\Home;

use App\Enums\HomeExpenseType;
use App\Models\HomeExpense;
use App\Models\HomeExpenseItem;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Monthly home spending against the allowance, with a week-by-week breakdown.
 */
class HomeExpenseReport
{
    /**
     * @return array<string, mixed>
     */
    public function handle(CarbonInterface $month): array
    {
        $start = CarbonImmutable::instance($month)->startOfMonth();
        $end = $start->endOfMonth();

        $expenses = HomeExpense::query()
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $end->toDateString())
            ->get(['id', 'type', 'requested_by', 'expense_date', 'total']);

        $itemsTotal = (float) $expenses->where('type', HomeExpenseType::Items)->sum('total');
        $cashTotal = (float) $expenses->where('type', HomeExpenseType::Cash)->sum('total');
        $allowance = (float) Setting::value('monthly_home_allowance');
        $used = $itemsTotal + $cashTotal;

        return [
            'month' => $start->format('Y-m'),
            'allowance' => round($allowance, 2),
            'items_total' => round($itemsTotal, 2),
            'cash_total' => round($cashTotal, 2),
            'total' => round($used, 2),
            'remaining' => round($allowance - $used, 2),
            'is_over_allowance' => $allowance > 0 && $used > $allowance,
            'weeks' => $this->weeks($start, $end, $expenses),
            'by_person' => $expenses->groupBy('requested_by')
                ->map(fn ($group, $person) => ['requested_by' => (string) $person, 'total' => round((float) $group->sum('total'), 2)])
                ->sortByDesc('total')
                ->values()
                ->all(),
            'top_items' => HomeExpenseItem::query()
                ->whereIn('home_expense_id', $expenses->pluck('id'))
                ->with('product:id,name')
                ->selectRaw('product_id, SUM(quantity_pieces) as pieces, SUM(line_total) as total')
                ->groupBy('product_id')
                ->orderByDesc('total')
                ->limit(10)
                ->get()
                ->map(fn (HomeExpenseItem $row) => [
                    'product_id' => $row->product_id,
                    'name' => $row->product?->name,
                    'pieces' => (int) $row->getAttribute('pieces'),
                    'total' => round((float) $row->getAttribute('total'), 2),
                ])
                ->all(),
        ];
    }

    /**
     * Weeks (Monday–Sunday) overlapping the month, clipped to the month.
     *
     * @param  Collection<int, HomeExpense>  $expenses
     * @return list<array{from: string, to: string, items_total: float, cash_total: float, total: float}>
     */
    private function weeks(CarbonImmutable $start, CarbonImmutable $end, $expenses): array
    {
        $weeks = [];

        for ($weekStart = $start->startOfWeek(CarbonInterface::MONDAY); $weekStart->lessThanOrEqualTo($end); $weekStart = $weekStart->addWeek()) {
            $from = $weekStart->max($start);
            $to = $weekStart->endOfWeek(CarbonInterface::SUNDAY)->min($end);

            $inWeek = $expenses->filter(fn (HomeExpense $expense) => $expense->expense_date->betweenIncluded($from->startOfDay(), $to->endOfDay()));
            $items = (float) $inWeek->where('type', HomeExpenseType::Items)->sum('total');
            $cash = (float) $inWeek->where('type', HomeExpenseType::Cash)->sum('total');

            $weeks[] = [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'items_total' => round($items, 2),
                'cash_total' => round($cash, 2),
                'total' => round($items + $cash, 2),
            ];
        }

        return $weeks;
    }
}
