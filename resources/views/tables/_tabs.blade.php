<div class="flex gap-2 text-sm">
    @can('viewAny', App\Models\RestaurantTable::class)
        <a href="{{ route('tables.index') }}" @class(['px-3 py-1.5 rounded-md', 'bg-indigo-600 text-white' => request()->routeIs('tables.*'), 'bg-white text-gray-700 border' => ! request()->routeIs('tables.*')])>{{ __('Floor') }}</a>
    @endcan
    @can('viewAny', App\Models\Reservation::class)
        <a href="{{ route('reservations.index') }}" @class(['px-3 py-1.5 rounded-md', 'bg-indigo-600 text-white' => request()->routeIs('reservations.*'), 'bg-white text-gray-700 border' => ! request()->routeIs('reservations.*')])>{{ __('Reservations') }}</a>
    @endcan
</div>
