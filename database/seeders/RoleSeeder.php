<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Default roles available in every tenant.
     */
    public const ROLES = [
        'Owner',
        'Admin',
        'Trainer',
        'Member',
    ];

    /**
     * Seed the four default roles for $tenantId.
     * Pass null to create global (team-less) roles, e.g. for testing.
     */
    public function run(int|null $tenantId = null): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);

        foreach (self::ROLES as $role) {
            Role::firstOrCreate([
                'name'       => $role,
                'guard_name' => 'web',
            ]);
        }

        // Reset to null so subsequent seeders are not accidentally scoped.
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
    }
}
