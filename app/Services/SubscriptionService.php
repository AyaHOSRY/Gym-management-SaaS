<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SubscriptionService
{
    /**
     * Subscribe a tenant to a plan.
     *
     * Any currently active subscription is cancelled before the new one is created
     * so a tenant always has at most one active subscription.
     *
     * @param  int  $durationDays  0 = no expiry (unlimited)
     */
    public function subscribe(Tenant $tenant, Plan $plan, int $durationDays = 30): Subscription
    {
        if (! $plan->is_active) {
            throw new RuntimeException("Plan [{$plan->name}] is not available.");
        }

        return DB::transaction(function () use ($tenant, $plan, $durationDays): Subscription {
            // Cancel any current active subscription.
            $this->cancelActive($tenant);

            $startsAt  = now();
            $expiresAt = $durationDays > 0
                ? $startsAt->copy()->addDays($durationDays)
                : null;

            return Subscription::withoutGlobalScopes()->create([
                'tenant_id'  => $tenant->id,
                'plan_id'    => $plan->id,
                'status'     => SubscriptionStatus::Active,
                'starts_at'  => $startsAt,
                'expires_at' => $expiresAt,
            ]);
        });
    }

    /**
     * Renew the given subscription by extending its expiry.
     */
    public function renew(Subscription $subscription, int $durationDays = 30): Subscription
    {
        if ($subscription->status === SubscriptionStatus::Cancelled) {
            throw new RuntimeException('A cancelled subscription cannot be renewed. Create a new subscription instead.');
        }

        $base = ($subscription->expires_at && $subscription->expires_at->isFuture())
            ? $subscription->expires_at
            : now();

        $subscription->update([
            'status'     => SubscriptionStatus::Active,
            'expires_at' => $base->copy()->addDays($durationDays),
        ]);

        return $subscription->fresh();
    }

    /**
     * Change the plan on the current active subscription (upgrade / downgrade).
     */
    public function changePlan(Tenant $tenant, Plan $newPlan): Subscription
    {
        $subscription = $this->getActive($tenant);

        if ($subscription === null) {
            throw new RuntimeException('Tenant has no active subscription to change.');
        }

        if (! $newPlan->is_active) {
            throw new RuntimeException("Plan [{$newPlan->name}] is not available.");
        }

        $subscription->update(['plan_id' => $newPlan->id]);

        return $subscription->fresh();
    }

    /**
     * Cancel the given subscription immediately.
     */
    public function cancel(Subscription $subscription): Subscription
    {
        $subscription->update(['status' => SubscriptionStatus::Cancelled]);

        return $subscription->fresh();
    }

    /**
     * Mark all active-but-past-expiry subscriptions for a tenant as expired.
     * Called by the middleware and can also be scheduled.
     */
    public function expireStale(Tenant $tenant): void
    {
        Subscription::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', SubscriptionStatus::Active)
            ->where('expires_at', '<=', now())
            ->update(['status' => SubscriptionStatus::Expired]);
    }

    /**
     * Return the current active subscription for the tenant, or null.
     */
    public function getActive(Tenant $tenant): ?Subscription
    {
        return Subscription::withoutGlobalScopes()
            ->with('plan')
            ->where('tenant_id', $tenant->id)
            ->active()
            ->latest('starts_at')
            ->first();
    }

    /**
     * Return true when the tenant has a current, non-expired subscription.
     */
    public function isActive(Tenant $tenant): bool
    {
        return $this->getActive($tenant) !== null;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function cancelActive(Tenant $tenant): void
    {
        Subscription::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', SubscriptionStatus::Active)
            ->update(['status' => SubscriptionStatus::Cancelled]);
    }
}
