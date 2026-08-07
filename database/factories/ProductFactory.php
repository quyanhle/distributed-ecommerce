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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => ucfirst($name),
            'slug' => str($name)->slug(),
            'description' => fake()->sentence(),
            'price_cents' => fake()->numberBetween(500, 50000),
            'stock' => fake()->numberBetween(0, 200),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-???')),
            'is_active' => true,
        ];
    }
}
