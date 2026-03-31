<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-gray-800 leading-tight">Admin Dashboard</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- Stats --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ([
                    ['label' => 'Total Users',        'value' => $stats['total_users'],        'icon' => 'users'],
                    ['label' => "Today's Bookings",   'value' => $stats['today_bookings'],     'icon' => 'calendar'],
                    ['label' => 'Pending Bookings',   'value' => $stats['pending_bookings'],   'icon' => 'clock'],
                    ['label' => 'Upcoming Bookings',  'value' => $stats['upcoming_bookings'],  'icon' => 'arrow'],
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
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-800">Recent Bookings</h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider text-xs">Member</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider text-xs">Service</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider text-xs">Trainer</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider text-xs">Date</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider text-xs">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @forelse ($recentBookings as $booking)
                                    @php
                                        $colors = ['pending' => 'yellow', 'confirmed' => 'green', 'cancelled' => 'red'];
                                        $c = $colors[$booking->status->value] ?? 'gray';
                                    @endphp
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3 font-medium text-gray-900">{{ $booking->user->name }}</td>
                                        <td class="px-4 py-3 text-gray-600">{{ $booking->title }}</td>
                                        <td class="px-4 py-3 text-gray-600">{{ $booking->trainer?->name ?? '—' }}</td>
                                        <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                            {{ $booking->start_at->format('M j, g:i A') }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                bg-{{ $c }}-100 text-{{ $c }}-800">
                                                {{ $booking->status->label() }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-400">No bookings yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Team sidebar --}}
                <div class="space-y-4">

                    {{-- Trainers --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                        <div class="px-6 py-4 border-b border-gray-100">
                            <h3 class="font-semibold text-gray-800">Trainers
                                <span class="ml-2 text-xs font-normal text-gray-400">({{ $trainers->count() }})</span>
                            </h3>
                        </div>
                        <div class="divide-y divide-gray-50">
                            @forelse ($trainers as $trainer)
                                <div class="flex items-center gap-3 px-6 py-3">
                                    <div class="h-8 w-8 rounded-full bg-green-100 flex items-center justify-center
                                        text-sm font-bold text-green-700">
                                        {{ strtoupper(substr($trainer->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800">{{ $trainer->name }}</p>
                                        <p class="text-xs text-gray-400">{{ $trainer->email }}</p>
                                    </div>
                                </div>
                            @empty
                                <p class="px-6 py-4 text-sm text-gray-400">No trainers assigned.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Recent Members --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                        <div class="px-6 py-4 border-b border-gray-100">
                            <h3 class="font-semibold text-gray-800">Recent Members</h3>
                        </div>
                        <div class="divide-y divide-gray-50">
                            @forelse ($members as $member)
                                <div class="flex items-center gap-3 px-6 py-3">
                                    <div class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center
                                        text-sm font-bold text-blue-700">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800">{{ $member->name }}</p>
                                        <p class="text-xs text-gray-400">{{ $member->email }}</p>
                                    </div>
                                </div>
                            @empty
                                <p class="px-6 py-4 text-sm text-gray-400">No members yet.</p>
                            @endforelse
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</x-app-layout>
