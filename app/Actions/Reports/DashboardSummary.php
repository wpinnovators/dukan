<?php

namespace App\Actions\Reports;

use App\Actions\Home\HomeExpenseReport;
use App\Actions\Khata\KhataDueList;
use App\Enums\Permission;
use App\Enums\StockMovementType;
use App\Models\Booker;
use App\Models\CashClosing;
use App\Models\KhataAccount;
use App\Models\KhataEntry;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Today's shop overview. Financial figures are only included for users who may see them.
 */
class DashboardSummary
{
    public function __construct(
        private KhataDueList $khataDueList,
        private HomeExpenseReport $homeExpenseReport,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(User $user, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $financial = $user->can(Permission::ViewFinancialReports->value);

        $todayClosing = CashClosing::query()->whereDate('closing_date', $today->toDateString())->first();
        $lowStock = Product::query()->where('is_active', true)->lowStock()->with('unit:id,name')->orderBy('name');
        $dueLists = $user->can(Permission::ManageKhata->value) ? $this->khataDueList->handle($today) : null;

        return [
            'date' => $today->toDateString(),
            'weekday' => $today->englishDayOfWeek,
            'boxes_opened_today' => (int) StockMovement::query()
                ->join('products', 'products.id', '=', 'stock_movements.product_id')
                ->where('stock_movements.type', StockMovementType::BoxOpened)
                ->whereDate('stock_movements.occurred_at', $today->toDateString())
                ->selectRaw('COALESCE(SUM(-stock_movements.quantity_pieces / products.pieces_per_unit), 0) as boxes')
                ->value('boxes'),
            'cash_counted_today' => $todayClosing !== null,
            'low_stock' => [
                'count' => (clone $lowStock)->count(),
                'items' => (clone $lowStock)->limit(8)->get()->map(fn (Product $product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'image_url' => $product->publicImageUrl('image'),
                    'stock_units' => $product->stock_units,
                    'loose_pieces' => $product->loose_pieces,
                    'unit' => $product->unit?->name,
                    'reorder_level_units' => $product->reorder_level_units,
                ])->all(),
            ],
            'bookers_today' => Booker::query()
                ->where('is_active', true)
                ->visitingOn($today->dayOfWeek)
                ->with('brands:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn (Booker $booker) => [
                    'id' => $booker->id,
                    'name' => $booker->name,
                    'phone' => $booker->phone,
                    'avatar_url' => $booker->publicImageUrl('avatar'),
                    'brands' => $booker->brands->pluck('name')->all(),
                ])->all(),
            'khata' => $dueLists === null ? null : [
                'total_outstanding' => round((float) KhataEntry::query()
                    ->selectRaw("COALESCE(SUM(CASE WHEN type = 'payment' THEN -amount ELSE amount END), 0) as balance")
                    ->value('balance'), 2),
                'accounts' => KhataAccount::query()->where('is_active', true)->count(),
                'due_soon_count' => $dueLists['due_soon']->count(),
                'overdue_count' => $dueLists['overdue']->count(),
            ],
            'sales' => $financial ? [
                'today' => $todayClosing ? (float) $todayClosing->gross_sales : null,
                'month_to_date' => round((float) CashClosing::query()
                    ->whereDate('closing_date', '>=', $today->startOfMonth()->toDateString())
                    ->whereDate('closing_date', '<=', $today->toDateString())
                    ->sum('gross_sales'), 2),
            ] : null,
            'home_allowance' => $financial
                ? collect($this->homeExpenseReport->handle($today))->only(['allowance', 'total', 'remaining', 'is_over_allowance'])->all()
                : null,
        ];
    }
}
