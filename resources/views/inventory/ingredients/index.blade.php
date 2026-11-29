<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Inventory') }}</h2>
            @can('create', App\Models\Ingredient::class)
                <a href="{{ route('inventory.ingredients.create') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('Add raw material') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('inventory._tabs')
            <x-flash />
            <x-low-stock-alert />

            {{-- Summary --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('Active raw materials') }}</div>
                    <div class="text-2xl font-semibold">{{ $summary['total'] }}</div>
                </div>
                <a href="{{ route('inventory.ingredients.index', ['stock' => 'low']) }}" class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('Low stock') }}</div>
                    <div class="text-2xl font-semibold text-amber-600">{{ $summary['low'] }}</div>
                </a>
                <a href="{{ route('inventory.ingredients.index', ['stock' => 'low']) }}" class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('Out of stock') }}</div>
                    <div class="text-2xl font-semibold text-red-600">{{ $summary['out'] }}</div>
                </a>
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="text-xs text-gray-500">{{ __('Stock value') }}</div>
                    <div class="text-2xl font-semibold">{{ setting('currency_symbol') }}{{ number_format($summary['value'], 2) }}</div>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search name / supplier...') }}" class="col-span-2 border-gray-300 rounded-md shadow-sm text-sm">
                <select name="stock" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All') }}</option>
                    <option value="low" @selected(($filters['stock'] ?? '') === 'low')>{{ __('Low / out of stock') }}</option>
                    <option value="inactive" @selected(($filters['stock'] ?? '') === 'inactive')>{{ __('Inactive') }}</option>
                </select>
                <div class="flex gap-2">
                    <x-primary-button class="flex-1 justify-center">{{ __('Filter') }}</x-primary-button>
                    <a href="{{ route('inventory.ingredients.index') }}" class="px-3 py-2 text-sm rounded-md border text-gray-700">{{ __('Reset') }}</a>
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-2">{{ __('Raw material') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('In stock') }}</th>
                            <th class="px-4 py-2 text-right hidden sm:table-cell">{{ __('Min level') }}</th>
                            <th class="px-4 py-2">{{ __('Status') }}</th>
                            <th class="px-4 py-2 text-right hidden md:table-cell">{{ __('Cost / unit') }}</th>
                            <th class="px-4 py-2 hidden lg:table-cell">{{ __('Supplier') }}</th>
                            <th class="px-4 py-2 hidden md:table-cell">{{ __('Recipes') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($ingredients as $ingredient)
                            <tr @class(['hover:bg-gray-50', 'opacity-50' => ! $ingredient->is_active])>
                                <td class="px-4 py-2">
                                    <a href="{{ route('inventory.ingredients.show', $ingredient) }}" class="font-medium text-indigo-700">{{ $ingredient->name }}</a>
                                    @unless ($ingredient->is_active) <span class="text-xs text-gray-500">({{ __('inactive') }})</span> @endunless
                                </td>
                                <td class="px-4 py-2 text-right font-semibold whitespace-nowrap">{{ $ingredient->format($ingredient->current_stock) }}</td>
                                <td class="px-4 py-2 text-right text-gray-500 whitespace-nowrap hidden sm:table-cell">{{ $ingredient->format($ingredient->min_stock) }}</td>
                                <td class="px-4 py-2"><x-stock-status-badge :ingredient="$ingredient" /></td>
                                <td class="px-4 py-2 text-right whitespace-nowrap hidden md:table-cell">{{ setting('currency_symbol') }}{{ number_format($ingredient->cost_per_unit, 2) }}/{{ $ingredient->unit->value }}</td>
                                <td class="px-4 py-2 text-gray-600 hidden lg:table-cell">{{ $ingredient->supplier ?: '—' }}</td>
                                <td class="px-4 py-2 text-gray-600 hidden md:table-cell">{{ $ingredient->menu_items_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">{{ __('No raw materials found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $ingredients->links() }}</div>
        </div>
    </div>
</x-app-layout>
