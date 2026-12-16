<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state: one believable, random product.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // unique() stops two products in one run from sharing a code.
            'code' => strtoupper(fake()->unique()->bothify('??-####')),
            'name' => ucfirst(fake()->words(3, true)),
            'quantity' => fake()->numberBetween(1, 500),
            'price' => fake()->randomFloat(2, 1, 3000),
            'description' => fake()->sentence(),
        ];
    }
}
