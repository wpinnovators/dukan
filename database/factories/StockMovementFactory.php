<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Note: creating movements through the factory does not update products.stock_pieces.
 * Use App\Actions\Inventory\RecordStockMovement when the cached stock matters.
 *
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'type' => StockMovementType::BoxOpened,
            'quantity_pieces' => -24,
            'unit_cost' => null,
            'user_id' => null,
            'note' => null,
            'occurred_at' => now(),
        ];
    }
}
