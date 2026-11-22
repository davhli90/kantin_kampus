<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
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
        return [
            'vendor_id' => User::factory(),
            'category_id' => Category::factory(),
            'name' => fake()->unique()->sentence(3),
            'description' => fake()->sentence(4),
            'price' => fake()->randomFloat(2, 500, 50000),
            'stock' => fake()->numberBetween(0, 50),
            'image_path' => null,
            'available' => true,
        ];
    }

    /**
     * Indicate that the product is out of stock.
     */
    public function unavailable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'available' => false,
        ]);
    }
}
