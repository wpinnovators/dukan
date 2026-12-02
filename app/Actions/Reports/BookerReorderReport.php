<?php

namespace App\Actions\Reports;

use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Booker;
use App\Models\Product;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * "What should we order at this booker's visit?"
 *
 * For each active product of the booker's brands:
 *   daily usage  = units used (boxes opened + taken home) over the last 28 days ÷ 28
 *   target units = max(ceil(daily usage × days until the booker's next visit), reorder level + 1)
 *   suggested    = target − units in stock − units already on order (never below zero)
 * Only products with a suggestion are listed.
 */
class BookerReorderReport
{
    public const USAGE_WINDOW_DAYS = 28;

    /**
     * @return array<int, array<string, mixed>> One group per booker: booker, next_visit_in_days, estimated_total, items.
     */
    public function handle(CarbonInterface $date, ?int $bookerId = null): array
    {
        $bookers = Booker::query()
            ->where('is_active', true)
            ->when(
                $bookerId,
                fn ($query) => $query->whereKey($bookerId),
                fn ($query) => $query->visitingOn($date->dayOfWeek),
            )
            ->with('brands:id,name')
            ->orderBy('name')
            ->get();

        return $bookers
            ->map(fn (Booker $booker) => $this->forBooker($booker, $date))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function forBooker(Booker $booker, CarbonInterface $date): array
    {
        $coverDays = $booker->daysUntilNextVisit($date);

        $products = Product::query()
            ->where('is_active', true)
            ->whereIn('brand_id', $booker->brands->pluck('id'))
            ->with('brand:id,name', 'unit:id,name')
            ->orderBy('name')
            ->get();

        $usage = $this->usedPieces($products->pluck('id'), $date);
        $pending = $this->pendingUnits($products->pluck('id'));

        $items = $products
            ->map(function (Product $product) use ($usage, $pending, $coverDays) {
                $perUnit = max(1, $product->pieces_per_unit);
                $dailyUsageUnits = ($usage[$product->id] ?? 0) / $perUnit / self::USAGE_WINDOW_DAYS;
                $pendingUnits = (int) ($pending[$product->id] ?? 0);

                $target = max(
                    (int) ceil(round($dailyUsageUnits * $coverDays, 4)),
                    $product->reorder_level_units > 0 ? $product->reorder_level_units + 1 : 0,
                );
                $suggested = max(0, $target - max(0, $product->stock_units) - $pendingUnits);

                return [
                    'product' => $product,
                    'stock_units' => $product->stock_units,
                    'loose_pieces' => $product->loose_pieces,
                    'daily_usage_units' => round($dailyUsageUnits, 2),
                    'pending_units' => $pendingUnits,
                    'target_units' => $target,
                    'suggested_units' => $suggested,
                    'unit_cost' => (float) $product->cost_price,
                    'estimated_cost' => round($suggested * (float) $product->cost_price, 2),
                ];
            })
            ->filter(fn (array $item) => $item['suggested_units'] > 0)
            ->values();

        return [
            'booker' => $booker,
            'next_visit_in_days' => $coverDays,
            'estimated_total' => round($items->sum('estimated_cost'), 2),
            'items' => $items->all(),
        ];
    }

    /**
     * Pieces used (boxes opened + taken home) per product in the usage window ending on $date.
     *
     * @param  Collection<int, int>  $productIds
     * @return Collection<int|string, int>
     */
    private function usedPieces(Collection $productIds, CarbonInterface $date): Collection
    {
        return StockMovement::query()
            ->whereIn('product_id', $productIds)
            ->whereIn('type', [StockMovementType::BoxOpened, StockMovementType::HomeExpense])
            ->where('occurred_at', '>', $date->endOfDay()->subDays(self::USAGE_WINDOW_DAYS))
            ->where('occurred_at', '<=', $date->endOfDay())
            ->groupBy('product_id')
            ->selectRaw('product_id, -SUM(quantity_pieces) as used')
            ->pluck('used', 'product_id')
            ->map(fn ($used): int => (int) $used);
    }

    /**
     * Units ordered but not yet delivered, per product.
     *
     * @param  Collection<int, int>  $productIds
     * @return Collection<int|string, int<0, max>>
     */
    private function pendingUnits(Collection $productIds): Collection
    {
        return PurchaseOrderItem::query()
            ->whereIn('product_id', $productIds)
            ->whereHas('purchaseOrder', fn ($query) => $query->whereIn('status', PurchaseOrderStatus::open()))
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(quantity_units - received_units) as pending')
            ->pluck('pending', 'product_id')
            ->map(fn ($pending): int => max(0, (int) $pending));
    }
}
