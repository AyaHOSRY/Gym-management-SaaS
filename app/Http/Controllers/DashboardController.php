<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private SubscriptionService $subscriptionService) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return match(true) {
            $user->hasRole('Owner') => $this->ownerDashboard($user),
            $user->hasRole('Admin') => $this->adminDashboard($user),
            default                 => view('dashboard.member', ['user' => $user]),
        };
    }

    private function ownerDashboard($user): View
    {
        $tenantId = TenantContext::get();
        $tenant   = Tenant::with('activeSubscription.plan')->findOrFail($tenantId);
        $subscription = $this->subscriptionService->getActive($tenant);

        $cacheKey = 'tenant:' . $tenantId . ':dashboard:owner';

        [$stats, $recentBookings, $usersByRole] = \Illuminate\Support\Facades\Cache::remember($cacheKey, 3600, function () {
            $stats = [
                'total_users'       => User::count(),
                'total_bookings'    => Booking::count(),
                'pending_bookings'  => Booking::pending()->count(),
                'confirmed_bookings'=> Booking::confirmed()->count(),
            ];

            $recentBookings = Booking::with(['user', 'trainer'])
                ->orderByDesc('created_at')
                ->limit(8)
                ->get();

            $usersByRole = User::with('roles')->get()
                ->groupBy(fn ($u) => $u->getRoleNames()->first() ?? 'No role');

            return [$stats, $recentBookings, $usersByRole];
        });

        return view('dashboard.owner', compact(
            'user', 'tenant', 'subscription', 'stats', 'recentBookings', 'usersByRole'
        ));
    }

    private function adminDashboard($user): View
    {
        $tenantId = TenantContext::get();
        $cacheKey = 'tenant:' . $tenantId . ':dashboard:admin';

        [$stats, $recentBookings, $members, $trainers] = \Illuminate\Support\Facades\Cache::remember($cacheKey, 3600, function () {
            $stats = [
                'total_users'       => User::count(),
                'today_bookings'    => Booking::whereDate('start_at', today())->count(),
                'pending_bookings'  => Booking::pending()->count(),
                'upcoming_bookings' => Booking::upcoming()->count(),
            ];

            $recentBookings = Booking::with(['user', 'trainer'])
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();

            $members  = User::role('Member')->limit(10)->get();
            $trainers = User::role('Trainer')->get();

            return [$stats, $recentBookings, $members, $trainers];
        });

        return view('dashboard.admin', compact(
            'user', 'stats', 'recentBookings', 'members', 'trainers'
        ));
    }
}
