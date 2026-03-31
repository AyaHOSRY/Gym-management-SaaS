<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_with_active_subscriptions_can_access_dashboard(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        TenantContext::set($tenant->id);

        Subscription::factory()->create(['tenant_id' => $tenant->id, 'status' => 'active', 'expires_at' => now()->addMonth()]);

        // Mock roles middleware
        $this->withoutMiddleware(\Spatie\Permission\Middlewares\RoleMiddleware::class);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
    }

    public function test_users_with_expired_subscriptions_are_redirected_to_renewal(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        TenantContext::set($tenant->id);

        Subscription::factory()->expired()->create(['tenant_id' => $tenant->id, 'status' => 'active']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertRedirect(route('subscription.expired'));
    }

    public function test_api_requests_with_expired_subscriptions_receive_402(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        TenantContext::set($tenant->id);

        Subscription::factory()->expired()->create(['tenant_id' => $tenant->id]);

        $response = $this->actingAs($user)->getJson(route('dashboard'));

        $response->assertStatus(402);
        $response->assertJson(['message' => 'Your subscription has expired. Please renew to continue.']);
    }
}
