<?php

namespace Database\Factories;

use App\Enums\HomeExpenseType;
use App\Models\HomeExpense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomeExpense>
 */
class HomeExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => HomeExpenseType::Cash,
            'requested_by' => 'Ejaz',
            'expense_date' => now()->toDateString(),
            'total' => 1000,
            'note' => null,
        ];
    }
}
