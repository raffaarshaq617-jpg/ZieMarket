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
        return [
            'image' => 'assets/assets/img/prod-' . $this->faker->numberBetween(1, 5) . '.jpg',
            'name' => ucfirst($this->faker->words(2, true)),
            'description' => $this->faker->sentence(),
            'price' => $this->faker->numberBetween(2, 100) * 1000,
            'stock' => $this->faker->numberBetween(5, 100),
        ];
    }
}
