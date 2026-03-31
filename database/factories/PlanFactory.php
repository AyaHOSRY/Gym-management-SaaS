<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Pro Plan',
            'price' => 2900,
            'features' => [],
            'is_active' => true,
        ];
    }
}
