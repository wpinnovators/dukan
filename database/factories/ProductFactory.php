<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'category_id' => null,
            'unit_id' => Unit::factory(),
            'name' => ucfirst(implode(' ', (array) fake()->unique()->words(2))),
            'name_ur' => null,
            'barcode' => fake()->unique()->ean13(),
            'unit_barcode' => null,
            'pieces_per_unit' => 24,
            'cost_price' => 480,
            'sale_price' => 25,
            'reorder_level_units' => 2,
            'is_active' => true,
        ];
    }

    /**
     * Set the current stock (bypasses the stock ledger; for test setup only).
     */
    public function withStock(int $pieces): static
    {
        return $this->afterCreating(fn (Product $product) => $product->forceFill(['stock_pieces' => $pieces])->save());
    }
}
