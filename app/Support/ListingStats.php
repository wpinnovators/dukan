<?php

namespace App\Support;

use App\Enums\LedgerEntryType;
use App\Enums\Permission;
use App\Enums\PurchaseOrderStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Booker;
use App\Models\Brand;
use App\Models\BrandLedgerEntry;
use App\Models\Delivery;
use App\Models\KhataAccount;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Summary figures shown above each admin list.
 */
final class ListingStats
{
    /**
     * @return array<string, int>
     */
    public static function users(): array
    {
        return [
            'total' => User::count(),
            'administrators' => User::role(Role::Administrator->value)->count(),
            'salesmen' => User::role(Role::Salesman->value)->count(),
            'inactive' => User::where('is_active', false)->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public static function brands(): array
    {
        return [
            'total' => Brand::count(),
            'active' => Brand::where('is_active', true)->count(),
            'products' => Product::where('is_active', true)->count(),
            'without_booker' => Brand::where('is_active', true)->doesntHave('bookers')->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public static function bookers(): array
    {
        return [
            'total' => Booker::count(),
            'active' => Booker::where('is_active', true)->count(),
            'visiting_today' => Booker::where('is_active', true)->visitingOn(now()->dayOfWeek)->count(),
            'brands_covered' => Brand::has('bookers')->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public static function suppliers(): array
    {
        return [
            'total' => Supplier::count(),
            'active' => Supplier::where('is_active', true)->count(),
            'brands_covered' => Brand::has('suppliers')->count(),
            'deliveries_this_month' => Delivery::whereNotNull('supplier_id')
                ->whereDate('received_on', '>=', now()->startOfMonth()->toDateString())->count(),
        ];
    }

    /**
     * Product and stock figures; stock value at cost is only for users who see financial reports.
     *
     * @return array<string, int|float|null>
     */
    public static function products(User $user): array
    {
        $active = Product::query()->where('is_active', true);

        return [
            'total' => (clone $active)->count(),
            'low_stock' => (clone $active)->lowStock()->count(),
            'out_of_stock' => (clone $active)->where('stock_pieces', '<=', 0)->count(),
            'boxes_opened_today' => (int) StockMovement::query()
                ->join('products', 'products.id', '=', 'stock_movements.product_id')
                ->where('stock_movements.type', StockMovementType::BoxOpened)
                ->whereDate('stock_movements.occurred_at', now()->toDateString())
                ->selectRaw('COALESCE(SUM(-stock_movements.quantity_pieces / products.pieces_per_unit), 0) as boxes')
                ->value('boxes'),
            'stock_value' => $user->can(Permission::ViewFinancialReports->value)
                ? round((float) (clone $active)->where('stock_pieces', '>', 0)
                    ->selectRaw('COALESCE(SUM(stock_pieces * cost_price / pieces_per_unit), 0) as value')
                    ->value('value'), 2)
                : null,
        ];
    }

    /**
     * Movement counts for the current filters' date range (defaults to this month).
     *
     * @return array<string, int>
     */
    public static function movements(?string $from, ?string $to): array
    {
        $from = $from ? CarbonImmutable::parse($from)->startOfDay() : now()->startOfMonth();
        $to = $to ? CarbonImmutable::parse($to)->endOfDay() : now()->endOfDay();

        $boxes = fn (StockMovementType $type, int $sign) => (int) StockMovement::query()
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->where('stock_movements.type', $type)
            ->whereBetween('stock_movements.occurred_at', [$from, $to])
            ->selectRaw($sign < 0
                ? 'COALESCE(SUM(-stock_movements.quantity_pieces / products.pieces_per_unit), 0) as boxes'
                : 'COALESCE(SUM(stock_movements.quantity_pieces / products.pieces_per_unit), 0) as boxes')
            ->value('boxes');

        return [
            'boxes_opened' => $boxes(StockMovementType::BoxOpened, -1),
            'units_received' => $boxes(StockMovementType::Purchase, 1),
            'home_use_entries' => StockMovement::where('type', StockMovementType::HomeExpense)->whereBetween('occurred_at', [$from, $to])->count(),
            'adjustments' => StockMovement::whereIn('type', [StockMovementType::Adjustment, StockMovementType::Return])->whereBetween('occurred_at', [$from, $to])->count(),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    public static function purchaseOrders(): array
    {
        $openItems = PurchaseOrderItem::query()
            ->whereHas('purchaseOrder', fn ($query) => $query->whereIn('status', PurchaseOrderStatus::open()));

        return [
            'open' => PurchaseOrder::where('status', PurchaseOrderStatus::Ordered)->count(),
            'partially_received' => PurchaseOrder::where('status', PurchaseOrderStatus::PartiallyReceived)->count(),
            'received_this_month' => PurchaseOrder::where('status', PurchaseOrderStatus::Received)
                ->whereDate('updated_at', '>=', now()->startOfMonth()->toDateString())->count(),
            'awaiting_value' => round((float) (clone $openItems)
                ->selectRaw('COALESCE(SUM((quantity_units - received_units) * unit_cost), 0) as value')
                ->value('value'), 2),
        ];
    }

    /**
     * @return array<string, int|float|string|null>
     */
    public static function deliveries(): array
    {
        $thisMonth = Delivery::query()->whereDate('received_on', '>=', now()->startOfMonth()->toDateString());

        return [
            'this_month' => (clone $thisMonth)->count(),
            'this_month_total' => round((float) (clone $thisMonth)->sum('total'), 2),
            'today' => Delivery::whereDate('received_on', now()->toDateString())->count(),
            'last_received_on' => Delivery::max('received_on'),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    public static function payables(): array
    {
        $balances = Brand::query()->withBalance()->get(['id'])->pluck('balance')->map(fn ($balance) => (float) $balance);
        $thisMonth = BrandLedgerEntry::query()->whereDate('entry_date', '>=', now()->startOfMonth()->toDateString());

        return [
            'total_outstanding' => round($balances->filter(fn (float $balance) => $balance > 0)->sum(), 2),
            'brands_owed' => $balances->filter(fn (float $balance) => $balance > 0)->count(),
            'billed_this_month' => round((float) (clone $thisMonth)->where('type', LedgerEntryType::Bill)->sum('amount'), 2),
            'paid_this_month' => round((float) (clone $thisMonth)->where('type', LedgerEntryType::Payment)->sum('amount'), 2),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    public static function khata(int $dueSoon, int $overdue): array
    {
        $accounts = KhataAccount::query()->withBalance()->where('is_active', true)->get();

        return [
            'total_outstanding' => round($accounts->sum(fn (KhataAccount $account) => max(0, (float) $account->balance)), 2),
            'accounts' => $accounts->count(),
            'over_limit' => $accounts->filter(fn (KhataAccount $account) => (float) $account->monthly_limit > 0 && (float) $account->balance > (float) $account->monthly_limit)->count(),
            'due_soon' => $dueSoon,
            'overdue' => $overdue,
        ];
    }
}
