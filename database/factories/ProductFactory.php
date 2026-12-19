<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => fake()->unique()->words(5, true),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 100000, 10000000),
            'stock' => fake()->numberBetween(5, 100),
            'is_active' => true,
        ];
    }
}
