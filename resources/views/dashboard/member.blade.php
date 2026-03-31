<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Dashboard</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 text-center">
                <div class="h-16 w-16 rounded-full bg-indigo-100 flex items-center justify-center mx-auto mb-4">
                    <span class="text-2xl font-bold text-indigo-600">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                </div>
                <h3 class="text-xl font-semibold text-gray-900">Welcome, {{ $user->name }}!</h3>
                <p class="text-gray-500 mt-2">
                    You are logged in as a
                    <span class="font-medium text-indigo-600">
                        {{ $user->getRoleNames()->first() ?? 'Member' }}
                    </span>.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
