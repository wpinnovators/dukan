<?php

namespace Database\Factories;

use App\Models\Booker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booker>
 */
class BookerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name('male'),
            'phone' => fake()->numerify('03#########'),
            'company' => fake()->company(),
            'visit_days' => [1],
            'notes' => null,
            'is_active' => true,
        ];
    }

    /**
     * @param  list<int>  $days  Carbon dayOfWeek values (0 = Sunday)
     */
    public function visitsOn(array $days): static
    {
        return $this->state(fn (array $attributes) => ['visit_days' => $days]);
    }
}
