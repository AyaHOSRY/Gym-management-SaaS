<?php

namespace Tests\Feature;

use App\Models\GymClass;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BookingSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_book_available_gym_classes(): void
    {
        Queue::fake();

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        TenantContext::set($tenant->id);

        $gymClass = GymClass::factory()->create(['capacity' => 10, 'tenant_id' => $tenant->id]);

        $this->withoutMiddleware(\App\Http\Middleware\CheckSubscription::class);

        $response = $this->actingAs($user)->post(route('gym-classes.bookings.store', $gymClass));

        $response->assertSessionHas('success', "You're booked into \"{$gymClass->name}\"!");
        
        $this->assertDatabaseHas('class_bookings', [
            'user_id' => $user->id,
            'gym_class_id' => $gymClass->id,
        ]);

        Queue::assertPushed(\App\Jobs\SendBookingConfirmationJob::class);
    }

    public function test_users_cannot_book_full_gym_classes(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        TenantContext::set($tenant->id);

        // Class with 1 capacity
        $gymClass = GymClass::factory()->create(['capacity' => 1, 'tenant_id' => $tenant->id]);

        // Another user already booked it
        \App\Models\ClassBooking::factory()->create(['gym_class_id' => $gymClass->id, 'tenant_id' => $tenant->id]);

        $this->withoutMiddleware(\App\Http\Middleware\CheckSubscription::class);

        $response = $this->actingAs($user)->post(route('gym-classes.bookings.store', $gymClass));

        $response->assertSessionHas('error');
        
        $this->assertDatabaseMissing('class_bookings', [
            'user_id' => $user->id,
            'gym_class_id' => $gymClass->id,
        ]);
    }

    public function test_users_can_cancel_their_own_bookings(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        TenantContext::set($tenant->id);

        $gymClass = GymClass::factory()->create(['tenant_id' => $tenant->id]);

        $booking = \App\Models\ClassBooking::factory()->create([
            'user_id' => $user->id,
            'gym_class_id' => $gymClass->id,
            'tenant_id' => $tenant->id,
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\CheckSubscription::class);

        $response = $this->actingAs($user)->delete(route('gym-classes.bookings.destroy', $gymClass));

        $response->assertSessionHas('success', "Your booking for \"{$gymClass->name}\" has been cancelled.");
        
        $this->assertDatabaseHas('class_bookings', [
            'id' => $booking->id,
            'status' => \App\Enums\ClassBookingStatus::Cancelled->value,
        ]);
    }
}
