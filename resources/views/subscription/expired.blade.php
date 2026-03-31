<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Subscription Expired') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-8">

            {{-- Banner --}}
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 text-center">
                <svg class="mx-auto h-12 w-12 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <h3 class="mt-3 text-xl font-bold text-yellow-800">Your subscription has expired</h3>
                <p class="mt-2 text-yellow-700">
                    Access to your gym management features has been paused.
                    Renew or choose a new plan below to restore full access.
                </p>
            </div>

            {{-- Plans --}}
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    <div class="bg-white shadow rounded-lg p-6 flex flex-col justify-between">
                        <div>
                            <h4 class="text-xl font-bold text-gray-900">{{ $plan->name }}</h4>
                            <p class="text-3xl font-extrabold text-indigo-600 mt-2">
                                ${{ number_format($plan->price, 2) }}
                                <span class="text-sm font-normal text-gray-500">/ 30 days</span>
                            </p>

                            @if ($plan->features)
                                <ul class="mt-4 space-y-1 text-sm text-gray-600">
                                    @foreach ($plan->features as $feature => $value)
                                        <li class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-green-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            {{ ucwords(str_replace('_', ' ', $feature)) }}:
                                            <strong>{{ $value }}</strong>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('subscription.store') }}" class="mt-6">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <input type="hidden" name="duration_days" value="30">
                            <button type="submit"
                                class="w-full inline-flex justify-center items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700">
                                Subscribe
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

        </div>
    </div>
</x-app-layout>
