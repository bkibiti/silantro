<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class HouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'House '.$this->faker->unique()->numberBetween(1, 9999),
            'monthly_rent' => $this->faker->numberBetween(50, 500) * 1000,
        ];
    }
}
