<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    public function __construct(private PermissionRegistrar $permissionRegistrar) {}

    /**
     * Detect the tenant from the authenticated user and:
     *  1. Store it in TenantContext so TenantScope filters all model queries.
     *  2. Tell spatie/laravel-permission which team (tenant) to scope roles against.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->tenant_id) {
            TenantContext::set($user->tenant_id);
            $this->permissionRegistrar->setPermissionsTeamId($user->tenant_id);
        }

        return $next($request);
    }
}
