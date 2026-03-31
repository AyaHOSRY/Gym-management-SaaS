<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Subscription') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-8">

            {{-- Flash messages --}}
            @if (session('success'))
                <div class="rounded-md bg-green-50 border border-green-200 p-4 text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Current subscription status --}}
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Current Subscription</h3>

                @if ($subscription)
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-2xl font-bold text-indigo-600">{{ $subscription->plan->name }}</p>
                            <p class="text-sm text-gray-500 mt-1">
                                Status:
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    {{ $subscription->status->label() }}
                                </span>
                            </p>
                            @if ($subscription->expires_at)
                                <p class="text-sm text-gray-500 mt-1">
                                    Expires: <strong>{{ $subscription->expires_at->toFormattedDateString() }}</strong>
                                    ({{ $subscription->expires_at->diffForHumans() }})
                                </p>
                            @else
                                <p class="text-sm text-gray-500 mt-1">No expiry (unlimited).</p>
                            @endif
                        </div>

                        <div class="flex gap-3">
                            {{-- Renew --}}
                            <form method="POST" action="{{ route('subscription.renew') }}">
                                @csrf
                                <input type="hidden" name="duration_days" value="30">
                                <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                                    Renew 30 days
                                </button>
                            </form>

                            {{-- Cancel --}}
                            <form method="POST" action="{{ route('subscription.cancel') }}"
                                onsubmit="return confirm('Cancel your subscription?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-red-100 text-red-700 text-sm font-medium rounded-md hover:bg-red-200">
                                    Cancel
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <p class="text-gray-500">You have no active subscription. Choose a plan below.</p>
                @endif
            </div>

            {{-- Available plans --}}
            <div>
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Available Plans</h3>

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
                                    class="w-full inline-flex justify-center items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700 disabled:opacity-50"
                                    @if($subscription && $subscription->plan_id === $plan->id) disabled @endif>
                                    {{ ($subscription && $subscription->plan_id === $plan->id) ? 'Current Plan' : 'Subscribe' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
