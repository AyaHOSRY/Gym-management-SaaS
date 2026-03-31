<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // 1. Create a demo tenant owner.
        $owner = User::create([
            'name'     => 'Demo Owner',
            'email'    => 'owner@demo.com',
            'password' => Hash::make('password'),
        ]);

        // 2. Create the tenant and link to owner.
        $tenant = Tenant::create([
            'name'     => "Demo Gym",
            'owner_id' => $owner->id,
        ]);

        // 3. Assign tenant to the owner.
        $owner->update(['tenant_id' => $tenant->id]);

        // 4. Seed default roles scoped to this tenant.
        $this->call(RoleSeeder::class, false, ['tenantId' => $tenant->id]);

        // 5. Assign the Owner role to the demo owner (scoped to tenant).
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
        $owner->assignRole('Owner');
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        
        // 6. Create Default Pricing Plans
        \App\Models\Plan::create([
            'name' => 'Basic Plan',
            'price' => 29.00,
            'features' => ['max_members' => 100, 'support' => 'Email'],
            'is_active' => true,
        ]);

        \App\Models\Plan::create([
            'name' => 'Pro Plan',
            'price' => 79.00,
            'features' => ['max_members' => 500, 'support' => 'Priority Phone', 'analytics' => 'Advanced'],
            'is_active' => true,
        ]);
    }
}
