<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanResource;
use App\Http\Resources\SubscriptionResource;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptionService) {}

    /**
     * GET /api/v1/subscriptions
     *
     * History of subscriptions for the current tenant.
     */
    public function index(): AnonymousResourceCollection
    {
        $subscriptions = Subscription::withoutGlobalScopes()
            ->with('plan')
            ->where('tenant_id', TenantContext::get())
            ->latest('starts_at')
            ->paginate(20);

        return SubscriptionResource::collection($subscriptions);
    }

    /**
     * GET /api/v1/subscriptions/active
     */
    public function active(): JsonResponse
    {
        $tenant       = Tenant::findOrFail(TenantContext::get());
        $subscription = $this->subscriptionService->getActive($tenant);

        if ($subscription === null) {
            return response()->json(['message' => 'No active subscription.'], 404);
        }

        return response()->json(new SubscriptionResource($subscription));
    }

    /**
     * GET /api/v1/plans
     */
    public function plans(): AnonymousResourceCollection
    {
        return PlanResource::collection(Plan::active()->orderBy('price')->get());
    }

    /**
     * POST /api/v1/subscriptions
     *
     * Subscribe the tenant to a plan.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'plan_id'       => ['required', 'integer', 'exists:plans,id'],
            'duration_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
        ]);

        $tenant = Tenant::findOrFail(TenantContext::get());
        $plan   = Plan::active()->findOrFail($data['plan_id']);

        $subscription = $this->subscriptionService->subscribe(
            $tenant,
            $plan,
            $request->integer('duration_days', 30)
        );

        return response()->json(
            new SubscriptionResource($subscription->load('plan')),
            201
        );
    }

    /**
     * POST /api/v1/subscriptions/renew
     */
    public function renew(Request $request): JsonResponse
    {
        $data = $request->validate([
            'duration_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
        ]);

        $tenant = Tenant::findOrFail(TenantContext::get());
        $sub    = Subscription::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->latest('starts_at')
            ->firstOrFail();

        $renewed = $this->subscriptionService->renew($sub, $request->integer('duration_days', 30));

        return response()->json(new SubscriptionResource($renewed->load('plan')));
    }

    /**
     * DELETE /api/v1/subscriptions
     *
     * Cancel the active subscription.
     */
    public function cancel(): JsonResponse
    {
        $tenant = Tenant::findOrFail(TenantContext::get());
        $sub    = $this->subscriptionService->getActive($tenant);

        if ($sub === null) {
            return response()->json(['message' => 'No active subscription to cancel.'], 404);
        }

        $this->subscriptionService->cancel($sub);

        return response()->json(['message' => 'Subscription cancelled.']);
    }
}
