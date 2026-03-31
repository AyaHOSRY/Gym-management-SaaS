<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use App\Support\TenantContext;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function __construct(private SubscriptionService $subscriptionService) {}

    /**
     * Allow the request through only when the current tenant has an active
     * subscription. Stale (past-expiry) subscriptions are marked expired
     * on the way in so the status is always fresh without a scheduled job.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! TenantContext::isSet()) {
            return $next($request);
        }

        $tenant = Tenant::find(TenantContext::get());

        if ($tenant === null) {
            return $next($request);
        }

        // Lazily expire any subscriptions whose time has run out.
        $this->subscriptionService->expireStale($tenant);

        if (! $this->subscriptionService->isActive($tenant)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your subscription has expired. Please renew to continue.',
                ], Response::HTTP_PAYMENT_REQUIRED);
            }

            return redirect()->route('subscription.expired');
        }

        return $next($request);
    }
}
