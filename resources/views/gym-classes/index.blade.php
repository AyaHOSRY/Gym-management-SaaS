<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-xl text-gray-800 leading-tight">Gym Classes</h2>
            @role('Owner|Admin')
            <a href="#create-class-modal"
               onclick="document.getElementById('create-class-modal').classList.remove('hidden')"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700">
                + New Class
            </a>
            @endrole
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Flash messages --}}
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

            {{-- Filter --}}
            <form method="GET" class="flex items-center gap-3">
                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="upcoming_only" value="0"
                        {{ request('upcoming_only') === '0' ? '' : 'checked' }}
                        onchange="this.form.submit()"
                        class="rounded border-gray-300 text-indigo-600">
                    Upcoming only
                </label>
            </form>

            {{-- Classes grid --}}
            @if ($classes->isEmpty())
                <div class="text-center py-16 text-gray-400">
                    <p class="text-lg font-medium">No classes scheduled.</p>
                </div>
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($classes as $class)
                        @php
                            $available = $class->capacity - ($class->confirmed_count ?? 0);
                            $available = max(0, $available);
                            $pct       = $class->capacity > 0 ? (($class->capacity - $available) / $class->capacity) * 100 : 0;
                            $booked    = in_array($class->id, $userBookedIds);
                        @endphp
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">

                            {{-- Header band --}}
                            <div class="px-5 pt-5 pb-3 border-b border-gray-50">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-bold text-gray-900 leading-snug">{{ $class->name }}</h3>
                                    @php $sc = ['scheduled' => 'blue', 'cancelled' => 'red', 'completed' => 'gray'][$class->status->value] ?? 'gray'; @endphp
                                    <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                        bg-{{ $sc }}-100 text-{{ $sc }}-700">
                                        {{ $class->status->label() }}
                                    </span>
                                </div>
                                @if ($class->trainer)
                                    <p class="text-xs text-indigo-600 mt-1 font-medium">
                                        Trainer: {{ $class->trainer->name }}
                                    </p>
                                @endif
                            </div>

                            <div class="px-5 py-4 flex-1 space-y-3">
                                {{-- Date / time --}}
                                <div class="flex items-center gap-2 text-sm text-gray-600">
                                    <svg class="h-4 w-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>{{ $class->starts_at->format('D, M j · g:i A') }}</span>
                                </div>

                                {{-- Capacity bar --}}
                                <div>
                                    <div class="flex justify-between text-xs text-gray-500 mb-1">
                                        <span>{{ $available }} slot{{ $available === 1 ? '' : 's' }} left</span>
                                        <span>{{ $class->capacity }} total</span>
                                    </div>
                                    <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all
                                            {{ $pct >= 90 ? 'bg-red-500' : ($pct >= 60 ? 'bg-yellow-400' : 'bg-green-500') }}"
                                            style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>

                                @if ($class->description)
                                    <p class="text-sm text-gray-500 line-clamp-2">{{ $class->description }}</p>
                                @endif
                            </div>

                            {{-- Action footer --}}
                            <div class="px-5 pb-5 flex gap-2">
                                <a href="{{ route('gym-classes.show', $class) }}"
                                   class="flex-1 text-center py-2 px-3 border border-gray-200 text-sm font-medium
                                    text-gray-700 rounded-lg hover:bg-gray-50">
                                    Details
                                </a>

                                @role('Member')
                                    @if ($booked)
                                        <form method="POST"
                                            action="{{ route('gym-classes.bookings.destroy', $class) }}"
                                            class="flex-1">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                class="w-full py-2 px-3 bg-red-50 border border-red-200 text-sm
                                                    font-medium text-red-700 rounded-lg hover:bg-red-100">
                                                Cancel Booking
                                            </button>
                                        </form>
                                    @elseif ($class->status->isBookable() && $available > 0 && $class->starts_at->isFuture())
                                        <form method="POST"
                                            action="{{ route('gym-classes.bookings.store', $class) }}"
                                            class="flex-1">
                                            @csrf
                                            <button type="submit"
                                                class="w-full py-2 px-3 bg-indigo-600 text-white text-sm
                                                    font-semibold rounded-lg hover:bg-indigo-700">
                                                Book Now
                                            </button>
                                        </form>
                                    @else
                                        <span class="flex-1 text-center py-2 px-3 bg-gray-100 text-sm
                                            text-gray-400 rounded-lg cursor-not-allowed">
                                            {{ $available === 0 ? 'Full' : 'Unavailable' }}
                                        </span>
                                    @endif
                                @endrole
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">{{ $classes->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Create class modal (Owner / Admin) --}}
    @role('Owner|Admin')
    <div id="create-class-modal"
         class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-bold text-lg text-gray-900">New Gym Class</h3>
                <button onclick="document.getElementById('create-class-modal').classList.add('hidden')"
                        class="text-gray-400 hover:text-gray-600">✕</button>
            </div>

            <form method="POST" action="{{ route('gym-classes.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Class Name</label>
                    <input name="name" required type="text" placeholder="e.g. Morning Yoga"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" rows="2"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Capacity</label>
                        <input name="capacity" type="number" min="1" max="500" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Trainer ID (optional)</label>
                        <input name="trainer_id" type="number" min="1"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Starts At</label>
                        <input name="starts_at" type="datetime-local" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ends At</label>
                        <input name="ends_at" type="datetime-local" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button"
                            onclick="document.getElementById('create-class-modal').classList.add('hidden')"
                            class="px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700">
                        Create Class
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endrole
</x-app-layout>
