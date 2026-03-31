<?php

namespace Tests\Feature;

use App\Models\GymClass;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenancyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_users_can_only_see_their_own_gym_classes(): void
    {
        $this->withoutExceptionHandling();
        
        // Scaffold tenants
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        // Scaffold users
        $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
        
        // Mock tenant context since the middleware sets it
        TenantContext::set($tenantA->id);

        // Scaffold classes using BelongsToTenant scope
        $classA = GymClass::factory()->create(['tenant_id' => $tenantA->id]);
        $classB = GymClass::factory()->create(['tenant_id' => $tenantB->id]);

        // Mock subscription middleware so it passes
        $this->withoutMiddleware(\App\Http\Middleware\CheckSubscription::class);

        $response = $this->actingAs($userA)->get(route('gym-classes.index'));

        $response->assertStatus(200);
        $response->assertSee($classA->name);
        $response->assertDontSee($classB->name);
    }

    public function test_tenant_users_cannot_access_other_tenants_classes(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $userA = User::factory()->create(['tenant_id' => $tenantA->id]);
        TenantContext::set($tenantA->id);

        $classB = GymClass::factory()->create(['tenant_id' => $tenantB->id]);

        $this->withoutMiddleware(\App\Http\Middleware\CheckSubscription::class);

        // Should return 404 because global scope filters it
        $response = $this->actingAs($userA)->get(route('gym-classes.show', $classB));

        $response->assertStatus(404);
    }
}
