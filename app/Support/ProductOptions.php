<?php

namespace App\Support;

use App\Models\Product;

/**
 * Compact product list for line-item pickers.
 */
final class ProductOptions
{
    /**
     * @return array<int, array{id: int, name: string, brand_id: int, unit: string|null, pieces_per_unit: int, cost_price: string, sale_price: string, stock_units: int}>
     */
    public static function all(): array
    {
        return Product::query()
            ->where('is_active', true)
            ->with('unit:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'brand_id' => $product->brand_id,
                'unit' => $product->unit?->name,
                'pieces_per_unit' => $product->pieces_per_unit,
                'cost_price' => $product->cost_price,
                'sale_price' => $product->sale_price,
                'stock_units' => $product->stock_units,
            ])
            ->values()
            ->all();
    }
}
