<div class="flex gap-2 text-sm">
    <a href="{{ route('inventory.ingredients.index') }}" @class(['px-3 py-1.5 rounded-md', 'bg-indigo-600 text-white' => request()->routeIs('inventory.ingredients.*'), 'bg-white text-gray-700 border' => ! request()->routeIs('inventory.ingredients.*')])>{{ __('Stock') }}</a>
    <a href="{{ route('inventory.movements.index') }}" @class(['px-3 py-1.5 rounded-md', 'bg-indigo-600 text-white' => request()->routeIs('inventory.movements.*'), 'bg-white text-gray-700 border' => ! request()->routeIs('inventory.movements.*')])>{{ __('Stock ledger') }}</a>
</div>
