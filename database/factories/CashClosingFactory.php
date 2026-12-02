<?php

namespace Database\Factories;

use App\Enums\CashClosingStatus;
use App\Models\CashClosing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashClosing>
 */
class CashClosingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'closing_date' => now()->toDateString(),
            'opening_float' => 0,
            'coins_amount' => 0,
            'counted_total' => 25000,
            'khata_cash_received' => 0,
            'gross_sales' => 25000,
            'kept_in_shop' => 2000,
            'taken_home' => 23000,
            'status' => CashClosingStatus::Submitted,
        ];
    }

    public function finalized(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CashClosingStatus::Finalized,
            'finalized_at' => now(),
        ]);
    }
}
