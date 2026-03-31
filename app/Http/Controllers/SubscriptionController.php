<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptionService) {}

    /**
     * Show all active plans and the tenant's current subscription.
     */
    public function index(): View
    {
        $tenant       = Tenant::findOrFail(TenantContext::get());
        $plans        = Plan::active()->orderBy('price')->get();
        $subscription = $this->subscriptionService->getActive($tenant);

        return view('subscription.index', compact('plans', 'subscription'));
    }

    /**
     * Subscribe the current tenant to the given plan.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'plan_id'       => ['required', 'integer', 'exists:plans,id'],
            'duration_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
        ]);

        $tenant = Tenant::findOrFail(TenantContext::get());
        $plan   = Plan::active()->findOrFail($request->plan_id);

        $this->subscriptionService->subscribe(
            $tenant,
            $plan,
            $request->integer('duration_days', 30)
        );

        return redirect()->route('subscription.index')
            ->with('success', "You are now subscribed to the {$plan->name} plan.");
    }

    /**
     * Cancel the current tenant's active subscription.
     */
    public function cancel(): RedirectResponse
    {
        $tenant       = Tenant::findOrFail(TenantContext::get());
        $subscription = $this->subscriptionService->getActive($tenant);

        if ($subscription) {
            $this->subscriptionService->cancel($subscription);
        }

        return redirect()->route('subscription.index')
            ->with('success', 'Your subscription has been cancelled.');
    }

    /**
     * Renew the current tenant's subscription.
     */
    public function renew(Request $request): RedirectResponse
    {
        $request->validate([
            'duration_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
        ]);

        $tenant       = Tenant::findOrFail(TenantContext::get());
        $subscription = Subscription::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->latest('starts_at')
            ->firstOrFail();

        $this->subscriptionService->renew(
            $subscription,
            $request->integer('duration_days', 30)
        );

        return redirect()->route('subscription.index')
            ->with('success', 'Your subscription has been renewed.');
    }

    /**
     * Expired notice page — reachable even without an active subscription.
     */
    public function expired(): View
    {
        $plans = Plan::active()->orderBy('price')->get();

        return view('subscription.expired', compact('plans'));
    }
}
