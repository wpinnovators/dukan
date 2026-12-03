<?php

namespace App\Actions\Home;

use App\Actions\Inventory\RecordStockMovement;
use App\Enums\HomeExpenseType;
use App\Enums\StockMovementType;
use App\Models\HomeExpense;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordHomeExpense
{
    public function __construct(private RecordStockMovement $recordStockMovement) {}

    /**
     * Items taken home: valued at the current sale price per piece and removed from stock.
     *
     * @param  array<int, array{product_id: int, quantity: int, unit?: string|null}>  $items  unit = "piece" (default) or "unit" (whole box/carton)
     */
    public function items(string $requestedBy, array $items, User $user, ?string $date = null, ?string $note = null): HomeExpense
    {
        return DB::transaction(function () use ($requestedBy, $items, $user, $date, $note) {
            $expense = HomeExpense::create([
                'type' => HomeExpenseType::Items,
                'requested_by' => $requestedBy,
                'expense_date' => $date ?? now()->toDateString(),
                'total' => 0,
                'note' => $note,
                'recorded_by' => $user->id,
            ]);

            $products = Product::query()->whereIn('id', array_column($items, 'product_id'))->get()->keyBy('id');
            $total = 0.0;

            foreach ($items as $item) {
                $product = $products[$item['product_id']];
                $pieces = ($item['unit'] ?? 'piece') === 'unit'
                    ? $item['quantity'] * max(1, $product->pieces_per_unit)
                    : $item['quantity'];
                $lineTotal = round($pieces * (float) $product->sale_price, 2);

                $expense->items()->create([
                    'product_id' => $product->id,
                    'quantity_pieces' => $pieces,
                    'unit_price' => $product->sale_price,
                    'line_total' => $lineTotal,
                ]);

                $this->recordStockMovement->handle(
                    product: $product,
                    type: StockMovementType::HomeExpense,
                    quantityPieces: -$pieces,
                    user: $user,
                    note: __('Home use: :name', ['name' => $requestedBy]),
                    reference: $expense,
                    occurredAt: $expense->expense_date->isToday() ? now() : $expense->expense_date->setTime(18, 0),
                );

                $total += $lineTotal;
            }

            $expense->update(['total' => round($total, 2)]);

            return $expense->load('items.product.unit', 'recorder');
        });
    }

    /**
     * Cash taken for home (for things the shop does not stock).
     */
    public function cash(string $requestedBy, float $amount, User $user, ?string $date = null, ?string $note = null): HomeExpense
    {
        return HomeExpense::create([
            'type' => HomeExpenseType::Cash,
            'requested_by' => $requestedBy,
            'expense_date' => $date ?? now()->toDateString(),
            'total' => round($amount, 2),
            'note' => $note,
            'recorded_by' => $user->id,
        ])->load('recorder');
    }

    /**
     * Delete a mistaken entry; items go back into stock.
     */
    public function delete(HomeExpense $expense, User $user): void
    {
        DB::transaction(function () use ($expense, $user) {
            foreach ($expense->items()->with('product')->get() as $item) {
                $this->recordStockMovement->handle(
                    product: $item->product,
                    type: StockMovementType::Adjustment,
                    quantityPieces: $item->quantity_pieces,
                    user: $user,
                    note: __('Reversed home expense #:id', ['id' => $expense->id]),
                );
            }

            $expense->delete();
        });
    }
}
