<?php

namespace App\Actions\Purchasing;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavePurchaseOrder
{
    /**
     * Create an order, or replace an order's items while nothing has been received yet.
     * A missing unit cost defaults to the product's current cost per unit.
     *
     * @param  array<string, mixed>  $data  Validated by PurchaseOrderRequest (booker_id, dates, note, items[product_id, quantity_units, unit_cost?]).
     */
    public function handle(PurchaseOrder $order, array $data, ?User $user = null): PurchaseOrder
    {
        if ($order->exists && $order->items()->where('received_units', '>', 0)->exists()) {
            throw ValidationException::withMessages([
                'items' => __('This order has deliveries and can no longer be changed.'),
            ]);
        }

        return DB::transaction(function () use ($order, $data, $user) {
            $order->fill([
                'booker_id' => $data['booker_id'],
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'expected_date' => $data['expected_date'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            if (! $order->exists) {
                $order->created_by = $user?->id;
            }

            $order->save();
            $order->items()->delete();

            $costs = Product::query()->whereIn('id', array_column($data['items'], 'product_id'))->pluck('cost_price', 'id');

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity_units' => $item['quantity_units'],
                    'unit_cost' => $item['unit_cost'] ?? $costs[$item['product_id']] ?? 0,
                ]);
            }

            return $order->load('items.product.unit', 'booker');
        });
    }
}
