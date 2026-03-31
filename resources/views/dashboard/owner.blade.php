<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-xl text-gray-800 leading-tight">Owner Dashboard</h2>
                <p class="text-sm text-gray-500 mt-0.5">{{ $tenant->name }}</p>
            </div>
            <a href="{{ route('subscription.index') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">
                Manage Subscription
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- Subscription banner --}}
            @if ($subscription)
                <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center">
                            <svg class="h-5 w-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-semibold text-indigo-900">{{ $subscription->plan->name }} Plan</p>
                            <p class="text-xs text-indigo-600">
                                @if ($subscription->expires_at)
                                    Expires {{ $subscription->expires_at->diffForHumans() }}
                                    ({{ $subscription->expires_at->format('M j, Y') }})
                                @else
                                    No expiry
                                @endif
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                        Active
                    </span>
                </div>
            @else
                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 flex items-center justify-between">
                    <p class="text-yellow-800 font-medium">No active subscription.</p>
                    <a href="{{ route('subscription.index') }}"
                       class="text-sm font-semibold text-yellow-700 underline hover:text-yellow-900">
                        Subscribe now →
                    </a>
                </div>
            @endif

            {{-- Stats grid --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ([
                    ['label' => 'Total Users',        'value' => $stats['total_users'],        'color' => 'blue'],
                    ['label' => 'Total Bookings',     'value' => $stats['total_bookings'],     'color' => 'purple'],
                    ['label' => 'Pending Bookings',   'value' => $stats['pending_bookings'],   'color' => 'yellow'],
                    ['label' => 'Confirmed Bookings', 'value' => $stats['confirmed_bookings'], 'color' => 'green'],
                ] as $stat)
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900">{{ $stat['value'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="grid lg:grid-cols-3 gap-6">

                {{-- Recent Bookings --}}
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h3 class="font-semibold text-gray-800">Recent Bookings</h3>
                    </div>
                    <div class="divide-y divide-gray-50">
                        @forelse ($recentBookings as $booking)
                            <div class="px-6 py-3 flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $booking->title }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $booking->user->name }}
                                        @if ($booking->trainer)
                                            · Trainer: {{ $booking->trainer->name }}
                                        @endif
                                        · {{ $booking->start_at->format('M j, g:i A') }}
                                    </p>
                                </div>
                                @php
                                    $colors = ['pending' => 'yellow', 'confirmed' => 'green', 'cancelled' => 'red'];
                                    $c = $colors[$booking->status->value] ?? 'gray';
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    bg-{{ $c }}-100 text-{{ $c }}-800">
                                    {{ $booking->status->label() }}
                                </span>
                            </div>
                        @empty
                            <p class="px-6 py-8 text-center text-sm text-gray-400">No bookings yet.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Users by Role --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h3 class="font-semibold text-gray-800">Team by Role</h3>
                    </div>
                    <div class="px-6 py-4 space-y-4">
                        @foreach ($usersByRole as $role => $users)
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $role }}</span>
                                    <span class="text-xs text-gray-400">{{ $users->count() }}</span>
                                </div>
                                @foreach ($users->take(4) as $member)
                                    <div class="flex items-center gap-2 py-1">
                                        <div class="h-6 w-6 rounded-full bg-indigo-100 flex items-center justify-center
                                            text-xs font-bold text-indigo-600">
                                            {{ strtoupper(substr($member->name, 0, 1)) }}
                                        </div>
                                        <span class="text-sm text-gray-700">{{ $member->name }}</span>
                                    </div>
                                @endforeach
                                @if ($users->count() > 4)
                                    <p class="text-xs text-gray-400 mt-1">+{{ $users->count() - 4 }} more</p>
                                @endif
                            </div>
                        @endforeach

                        @if ($usersByRole->isEmpty())
                            <p class="text-sm text-gray-400 text-center py-4">No team members yet.</p>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
