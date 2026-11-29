<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Menu') }}</h2>
            @can('create', App\Models\MenuItem::class)
                <a href="{{ route('menu.items.create') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('Add item') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('menu._tabs')
            <x-flash />

            {{-- Filters --}}
            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-2 md:grid-cols-5 gap-3">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search item...') }}" class="col-span-2 md:col-span-1 border-gray-300 rounded-md shadow-sm text-sm">
                <select name="category" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category'] ?? '') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <select name="type" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('Veg + Non-veg') }}</option>
                    @foreach ($foodTypes as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <select name="available" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('Any status') }}</option>
                    <option value="1" @selected(($filters['available'] ?? '') === '1')>{{ __('Available') }}</option>
                    <option value="0" @selected(($filters['available'] ?? '') === '0')>{{ __('Unavailable') }}</option>
                </select>
                <div class="flex gap-2">
                    <x-primary-button class="flex-1 justify-center">{{ __('Filter') }}</x-primary-button>
                    <a href="{{ route('menu.items.index') }}" class="px-3 py-2 text-sm rounded-md border text-gray-700">{{ __('Reset') }}</a>
                </div>
            </form>

            {{-- Items grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @forelse ($items as $item)
                    <div @class(['bg-white shadow-sm rounded-lg overflow-hidden flex flex-col', 'opacity-60' => ! $item->is_available])>
                        <div class="h-36 bg-gray-100 flex items-center justify-center">
                            @if ($item->imageUrl())
                                <img src="{{ $item->imageUrl() }}" alt="{{ $item->name }}" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <span class="text-4xl text-gray-300">🍽</span>
                            @endif
                        </div>
                        <div class="p-4 flex-1 flex flex-col gap-2">
                            <div class="flex items-start gap-2">
                                <x-food-type-icon :type="$item->food_type" class="mt-1" />
                                <div class="flex-1">
                                    <div class="font-medium text-gray-900">{{ $item->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $item->category->name }}</div>
                                </div>
                                <div class="font-semibold text-gray-900 whitespace-nowrap">{{ setting('currency_symbol') }}{{ number_format($item->price, 2) }}</div>
                            </div>
                            @if ($item->description)
                                <p class="text-sm text-gray-600 line-clamp-2">{{ $item->description }}</p>
                            @endif

                            <div class="mt-auto flex items-center justify-between gap-2 pt-2">
                                @can('toggleAvailability', $item)
                                    <form method="POST" action="{{ route('menu.items.availability', $item) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="flex items-center gap-2 text-sm" aria-label="{{ __('Toggle availability') }}">
                                            <span @class(['relative inline-flex h-5 w-9 rounded-full transition', 'bg-green-500' => $item->is_available, 'bg-gray-300' => ! $item->is_available])>
                                                <span @class(['absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition', 'left-4' => $item->is_available, 'left-0.5' => ! $item->is_available])></span>
                                            </span>
                                            <span class="{{ $item->is_available ? 'text-green-700' : 'text-gray-500' }}">{{ $item->is_available ? __('Available') : __('Unavailable') }}</span>
                                        </button>
                                    </form>
                                @endcan
                                <div class="flex gap-2">
                                    @can('update', $item)
                                        <a href="{{ route('menu.items.edit', $item) }}" class="text-sm text-indigo-700">{{ __('Edit') }}</a>
                                        <a href="{{ route('menu.items.recipe.edit', $item) }}" class="text-sm text-gray-600">{{ __('Recipe') }}</a>
                                    @endcan
                                    @can('delete', $item)
                                        <form method="POST" action="{{ route('menu.items.destroy', $item) }}" onsubmit="return confirm('Delete {{ addslashes($item->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button class="text-sm text-red-600">{{ __('Delete') }}</button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="col-span-full p-6 text-center text-gray-500 bg-white rounded-lg">{{ __('No menu items found.') }}</p>
                @endforelse
            </div>

            <div>{{ $items->links() }}</div>
        </div>
    </div>
</x-app-layout>
