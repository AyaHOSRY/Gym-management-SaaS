<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('gym-classes.index') }}"
                   class="text-sm text-indigo-600 hover:underline mb-1 inline-block">← All Classes</a>
                <h2 class="font-bold text-xl text-gray-800">{{ $gymClass->name }}</h2>
            </div>
            @php $sc = ['scheduled' => 'blue', 'cancelled' => 'red', 'completed' => 'gray'][$gymClass->status->value] ?? 'gray'; @endphp
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold
                bg-{{ $sc }}-100 text-{{ $sc }}-700">
                {{ $gymClass->status->label() }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Flash --}}
            @if (session('success'))
                <div class="rounded-lg bg-green-50 border border-green-200 p-4 text-green-800 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-lg bg-red-50 border border-red-200 p-4 text-red-800 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            <div class="grid lg:grid-cols-3 gap-6">

                {{-- Class details --}}
                <div class="lg:col-span-2 space-y-5">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
                        @if ($gymClass->description)
                            <p class="text-gray-600 leading-relaxed">{{ $gymClass->description }}</p>
                        @endif

                        <div class="grid sm:grid-cols-2 gap-4 pt-2">
                            <div class="flex items-center gap-3">
                                <div class="h-9 w-9 rounded-lg bg-indigo-50 flex items-center justify-center">
                                    <svg class="h-5 w-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-400 font-medium">Date & Time</p>
                                    <p class="text-sm font-semibold text-gray-800">
                                        {{ $gymClass->starts_at->format('D, M j, Y') }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{ $gymClass->starts_at->format('g:i A') }} – {{ $gymClass->ends_at->format('g:i A') }}
                                        ({{ $gymClass->starts_at->diffInMinutes($gymClass->ends_at) }} min)
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="h-9 w-9 rounded-lg bg-green-50 flex items-center justify-center">
                                    <svg class="h-5 w-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-400 font-medium">Capacity</p>
                                    <p class="text-sm font-semibold text-gray-800">
                                        {{ $gymClass->capacity - $available }}/{{ $gymClass->capacity }} booked
                                    </p>
                                    <p class="text-xs {{ $available === 0 ? 'text-red-500' : 'text-green-600' }} font-medium">
                                        {{ $available }} slot{{ $available === 1 ? '' : 's' }} remaining
                                    </p>
                                </div>
                            </div>

                            @if ($gymClass->trainer)
                                <div class="flex items-center gap-3">
                                    <div class="h-9 w-9 rounded-lg bg-purple-50 flex items-center justify-center">
                                        <svg class="h-5 w-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-400 font-medium">Trainer</p>
                                        <p class="text-sm font-semibold text-gray-800">{{ $gymClass->trainer->name }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Capacity bar --}}
                        @php $pct = $gymClass->capacity > 0 ? (($gymClass->capacity - $available) / $gymClass->capacity) * 100 : 0; @endphp
                        <div class="pt-2">
                            <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all
                                    {{ $pct >= 90 ? 'bg-red-500' : ($pct >= 60 ? 'bg-yellow-400' : 'bg-green-500') }}"
                                    style="width: {{ $pct }}%"></div>
                            </div>
                            <p class="text-xs text-gray-400 mt-1 text-right">{{ round($pct) }}% full</p>
                        </div>
                    </div>

                    {{-- Attendees (Owner / Admin) --}}
                    @role('Owner|Admin')
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                        <div class="px-6 py-4 border-b border-gray-100">
                            <h3 class="font-semibold text-gray-800">
                                Attendees
                                <span class="ml-1 text-sm font-normal text-gray-400">({{ $attendees->count() }})</span>
                            </h3>
                        </div>
                        <div class="divide-y divide-gray-50">
                            @forelse ($attendees as $booking)
                                <div class="flex items-center justify-between px-6 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 rounded-full bg-indigo-100 flex items-center
                                            justify-center text-sm font-bold text-indigo-600">
                                            {{ strtoupper(substr($booking->user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-800">{{ $booking->user->name }}</p>
                                            <p class="text-xs text-gray-400">{{ $booking->user->email }}</p>
                                        </div>
                                    </div>
                                    <span class="text-xs text-green-700 bg-green-100 px-2 py-0.5 rounded-full font-medium">
                                        Confirmed
                                    </span>
                                </div>
                            @empty
                                <p class="px-6 py-6 text-sm text-gray-400 text-center">No bookings yet.</p>
                            @endforelse
                        </div>
                    </div>
                    @endrole
                </div>

                {{-- Booking card --}}
                <div class="space-y-4">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        @role('Member')
                            @if ($isBooked)
                                <div class="text-center mb-4">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-100 text-green-800
                                        rounded-full text-sm font-semibold">
                                        ✓ You're booked!
                                    </span>
                                </div>
                                <form method="POST"
                                    action="{{ route('gym-classes.bookings.destroy', $gymClass) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                        onclick="return confirm('Cancel your booking?')"
                                        class="w-full py-2.5 px-4 bg-red-50 border border-red-200 text-red-700
                                            text-sm font-semibold rounded-lg hover:bg-red-100 transition-colors">
                                        Cancel My Booking
                                    </button>
                                </form>
                            @elseif ($gymClass->status->isBookable() && $available > 0 && $gymClass->starts_at->isFuture())
                                <p class="text-sm text-gray-600 mb-4 text-center">
                                    <strong class="text-gray-900">{{ $available }}</strong>
                                    slot{{ $available === 1 ? '' : 's' }} available
                                </p>
                                <form method="POST"
                                    action="{{ route('gym-classes.bookings.store', $gymClass) }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full py-2.5 px-4 bg-indigo-600 text-white text-sm
                                            font-bold rounded-lg hover:bg-indigo-700 transition-colors">
                                        Book This Class
                                    </button>
                                </form>
                            @elseif ($available === 0)
                                <div class="text-center py-3">
                                    <p class="text-red-600 font-semibold text-sm">Class is fully booked</p>
                                    <p class="text-xs text-gray-400 mt-1">No slots remaining</p>
                                </div>
                            @else
                                <div class="text-center py-3">
                                    <p class="text-gray-500 text-sm">This class is not available for booking.</p>
                                </div>
                            @endif
                        @else
                            @guest
                                <p class="text-sm text-center text-gray-500">
                                    <a href="{{ route('login') }}" class="text-indigo-600 font-medium hover:underline">Log in</a>
                                    to book this class.
                                </p>
                            @endguest
                        @endrole
                    </div>

                    {{-- Admin actions --}}
                    @role('Owner|Admin')
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Admin Actions</p>
                        @if ($gymClass->status === \App\Enums\GymClassStatus::Scheduled)
                            <form method="POST"
                                action="{{ route('gym-classes.destroy', $gymClass) }}"
                                onsubmit="return confirm('Cancel this class? All attendees will lose their bookings.')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    class="w-full py-2 px-4 bg-red-50 border border-red-200 text-red-700
                                        text-sm font-medium rounded-lg hover:bg-red-100">
                                    Cancel Class
                                </button>
                            </form>
                        @endif
                    </div>
                    @endrole
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
