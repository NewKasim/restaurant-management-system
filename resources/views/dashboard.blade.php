<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Dashboard') }}</h2>
            <span class="text-sm text-gray-500">{{ __('Hi') }}, {{ auth()->user()->name }} · <x-role-badge :user="auth()->user()" /> · {{ now()->format('D, d M Y') }}</span>
        </div>
    </x-slot>

    <div class="py-4 sm:py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />
            <x-clock-card />

            {{-- Quick actions by role --}}
            <div class="flex flex-wrap gap-2">
                @can('create', App\Models\Order::class)
                    <a href="{{ route('orders.create') }}" class="px-3 py-2 rounded-md bg-indigo-600 text-white text-sm font-semibold">+ {{ __('New order') }}</a>
                @endcan
                @can('viewAny', App\Models\RestaurantTable::class)
                    <a href="{{ route('tables.index') }}" class="px-3 py-2 rounded-md bg-white border text-sm">🍽 {{ __('Tables') }}</a>
                @endcan
                @can('view-kitchen')
                    <a href="{{ route('kitchen.index') }}" class="px-3 py-2 rounded-md bg-white border text-sm">👨‍🍳 {{ __('Kitchen board') }}</a>
                @endcan
                @can('viewAny', App\Models\Invoice::class)
                    <a href="{{ route('invoices.index') }}" class="px-3 py-2 rounded-md bg-white border text-sm">🧾 {{ __('Bills') }}</a>
                @endcan
                @can('view-reports')
                    <a href="{{ route('reports.sales', ['preset' => 'today']) }}" class="px-3 py-2 rounded-md bg-white border text-sm">📊 {{ __("Today's report") }}</a>
                @endcan
            </div>

            {{-- Live blocks, re-fetched every N seconds (setting: dashboard_refresh_seconds) --}}
            <div class="space-y-4" x-data="dashboardLive(@js(route('dashboard.live')), {{ (int) setting('dashboard_refresh_seconds', 30) }})" x-ref="live">
                @include('dashboard._live')
            </div>

            <x-low-stock-alert />
            <x-todays-reservations />
        </div>
    </div>

    @push('scripts')
        <script>
            function dashboardLive(url, seconds) {
                return {
                    init() {
                        if (seconds > 0) setInterval(() => this.refresh(), seconds * 1000);
                    },
                    async refresh() {
                        if (document.hidden) return; // do not poll in a background tab
                        try {
                            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                            if (res.ok) this.$refs.live.innerHTML = await res.text();
                        } catch (e) { /* offline: keep the last numbers */ }
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
