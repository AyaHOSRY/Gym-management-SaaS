<?php

namespace Database\Factories;

use App\Models\GymClass;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClassBookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'gym_class_id' => GymClass::factory(),
            'user_id' => User::factory(),
            'status' => 'confirmed',
        ];
    }
}
