<?php

namespace Database\Factories;

use App\Models\Delivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_order_id' => null,
            'supplier_id' => null,
            'invoice_no' => fake()->bothify('INV-####'),
            'received_on' => now()->toDateString(),
            'total' => 0,
        ];
    }
}
