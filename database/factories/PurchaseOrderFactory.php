<?php

namespace Database\Factories;

use App\Enums\PurchaseOrderStatus;
use App\Models\Booker;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booker_id' => Booker::factory(),
            'status' => PurchaseOrderStatus::Ordered,
            'order_date' => now()->toDateString(),
            'expected_date' => null,
            'note' => null,
        ];
    }
}
