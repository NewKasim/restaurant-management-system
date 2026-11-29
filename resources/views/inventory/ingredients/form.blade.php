<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $ingredient->exists ? __('Edit').' '.$ingredient->name : __('New Raw Material') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <form method="POST" action="{{ $ingredient->exists ? route('inventory.ingredients.update', $ingredient) : route('inventory.ingredients.store') }}" class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-4">
                @csrf
                @if ($ingredient->exists) @method('PUT') @endif

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <x-input-label for="name" :value="__('Name *')" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $ingredient->name)" placeholder="Paneer" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="unit" :value="__('Unit *')" />
                        <select id="unit" name="unit" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->value }}" @selected(old('unit', $ingredient->unit?->value) === $unit->value)>{{ $unit->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('unit')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="min_stock" :value="__('Low stock level *')" />
                        <x-text-input id="min_stock" name="min_stock" type="number" step="0.001" min="0" class="mt-1 block w-full" :value="old('min_stock', (float) $ingredient->min_stock)" required />
                        <p class="text-xs text-gray-500 mt-1">{{ __('Alert shows when stock is at or below this.') }}</p>
                        <x-input-error :messages="$errors->get('min_stock')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="cost_per_unit" :value="__('Cost per unit')" />
                        <x-text-input id="cost_per_unit" name="cost_per_unit" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('cost_per_unit', (float) $ingredient->cost_per_unit)" />
                        <x-input-error :messages="$errors->get('cost_per_unit')" class="mt-1" />
                    </div>
                    @unless ($ingredient->exists)
                        <div>
                            <x-input-label for="opening_stock" :value="__('Opening stock')" />
                            <x-text-input id="opening_stock" name="opening_stock" type="number" step="0.001" min="0" class="mt-1 block w-full" :value="old('opening_stock')" placeholder="0" />
                            <x-input-error :messages="$errors->get('opening_stock')" class="mt-1" />
                        </div>
                    @endunless
                    <div class="col-span-2">
                        <x-input-label for="supplier" :value="__('Supplier')" />
                        <x-text-input id="supplier" name="supplier" class="mt-1 block w-full" :value="old('supplier', $ingredient->supplier)" placeholder="Sharma Dairy, 98xxxxxx10" />
                        <x-input-error :messages="$errors->get('supplier')" class="mt-1" />
                    </div>
                </div>
                @if ($ingredient->exists)
                    <p class="text-xs text-gray-500">{{ __('Current stock') }}: <b>{{ $ingredient->format($ingredient->current_stock) }}</b>. {{ __('To change stock, use a stock entry (purchase / usage / adjustment) on the detail page.') }}</p>
                @endif
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $ingredient->is_active))>
                    {{ __('Active') }}
                </label>

                <div class="flex justify-end gap-2">
                    <a href="{{ $ingredient->exists ? route('inventory.ingredients.show', $ingredient) : route('inventory.ingredients.index') }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>

            @if ($ingredient->exists)
                <form method="POST" action="{{ route('inventory.ingredients.destroy', $ingredient) }}" onsubmit="return confirm('Delete {{ addslashes($ingredient->name) }}?')" class="text-right">
                    @csrf @method('DELETE')
                    <button class="text-sm text-red-600 underline">{{ __('Delete this raw material') }}</button>
                    <p class="text-xs text-gray-500">{{ __('Only possible when it has no stock history and no recipe.') }}</p>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
