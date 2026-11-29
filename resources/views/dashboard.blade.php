<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Dashboard') }}</h2>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash />
            <x-clock-card />
            <x-low-stock-alert />
            <x-todays-reservations />
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <p class="text-lg text-gray-900">
                    {{ __('Welcome') }}, <span class="font-semibold">{{ auth()->user()->name }}</span>
                </p>
                <p class="mt-1 text-sm text-gray-600">
                    {{ __('You are logged in as') }} <x-role-badge :user="auth()->user()" />
                </p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-800 mb-3">{{ __('Your access') }}</h3>
                <div class="flex flex-wrap gap-2">
                    @forelse (auth()->user()->getAllPermissions()->sortBy('name') as $permission)
                        <span class="px-2 py-1 rounded bg-gray-100 text-gray-700 text-xs">{{ ucfirst($permission->name) }}</span>
                    @empty
                        <span class="text-sm text-gray-500">{{ __('No permissions assigned.') }}</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
