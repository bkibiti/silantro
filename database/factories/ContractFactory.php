<?php

namespace Database\Factories;

use App\Models\Contract;
use App\Models\House;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    public function definition(): array
    {
        return [
            'house_id' => House::factory(),
            'tenant_id' => Tenant::factory(),
            'start_date' => now()->toDateString(),
            'monthly_rent' => $this->faker->numberBetween(50, 500) * 1000,
        ];
    }
}
