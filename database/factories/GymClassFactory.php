<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GymClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'trainer_id' => User::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'capacity' => 10,
            'starts_at' => now()->addDays(1)->setHour(10),
            'ends_at' => now()->addDays(1)->setHour(11),
            'status' => 'scheduled',
        ];
    }
}
