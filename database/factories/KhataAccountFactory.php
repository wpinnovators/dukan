<?php

namespace Database\Factories;

use App\Models\KhataAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KhataAccount>
 */
class KhataAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName('male'),
            'last_name' => fake()->lastName(),
            'phone' => fake()->unique()->numerify('03#########'),
            'address' => fake()->streetAddress(),
            'monthly_limit' => 10000,
            'payment_day' => 5,
            'notes' => null,
            'is_active' => true,
        ];
    }
}
