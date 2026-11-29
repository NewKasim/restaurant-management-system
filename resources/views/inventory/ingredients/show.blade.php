<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $ingredient->name }}</h2>
            @can('update', $ingredient)
                <a href="{{ route('inventory.ingredients.edit', $ingredient) }}" class="text-sm text-indigo-700">{{ __('Edit') }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <a href="{{ route('inventory.ingredients.index') }}" class="text-sm text-gray-600">&larr; {{ __('All raw materials') }}</a>
            <x-flash />

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                {{-- Stock card --}}
                <div class="bg-white shadow-sm rounded-lg p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500">{{ __('In stock') }}</span>
                        <x-stock-status-badge :ingredient="$ingredient" />
                    </div>
                    <div class="text-3xl font-semibold">{{ $ingredient->format($ingredient->current_stock) }}</div>
                    <dl class="text-sm grid grid-cols-2 gap-1 text-gray-600">
                        <dt>{{ __('Low stock level') }}</dt><dd class="text-right">{{ $ingredient->format($ingredient->min_stock) }}</dd>
                        <dt>{{ __('Cost / unit') }}</dt><dd class="text-right">{{ setting('currency_symbol') }}{{ number_format($ingredient->cost_per_unit, 2) }}</dd>
                        <dt>{{ __('Stock value') }}</dt><dd class="text-right">{{ setting('currency_symbol') }}{{ number_format($ingredient->stockValue(), 2) }}</dd>
                        <dt>{{ __('Supplier') }}</dt><dd class="text-right">{{ $ingredient->supplier ?: '—' }}</dd>
                    </dl>
                    @unless ($ingredient->is_active)
                        <p class="text-xs text-red-600">{{ __('Inactive: stock entries are disabled.') }}</p>
                    @endunless
                </div>

                {{-- Stock entry --}}
                <div class="bg-white shadow-sm rounded-lg p-4 lg:col-span-2">
                    <h3 class="font-semibold text-gray-800 mb-3">{{ __('Stock entry') }}</h3>
                    @if ($types->isEmpty())
                        <p class="text-sm text-gray-500">{{ __('You cannot add stock entries for this item.') }}</p>
                    @else
                        <form method="POST" action="{{ route('inventory.movements.store', $ingredient) }}" class="grid grid-cols-2 md:grid-cols-4 gap-3"
                              x-data="{ type: '{{ old('type', $types->first()->value) }}' }">
                            @csrf
                            <div class="col-span-2 md:col-span-4 flex flex-wrap gap-2">
                                @foreach ($types as $type)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="type" value="{{ $type->value }}" x-model="type" class="sr-only peer">
                                        <span class="inline-block px-3 py-1.5 rounded-md border text-sm peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:border-indigo-600">{{ $type->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div>
                                <x-input-label for="quantity">
                                    <span x-text="type === 'adjustment' ? '{{ __('Physical count') }}' : '{{ __('Quantity') }}'"></span> ({{ $ingredient->unit->value }}) *
                                </x-input-label>
                                <x-text-input id="quantity" name="quantity" type="number" step="0.001" min="0" class="mt-1 block w-full" :value="old('quantity')" required />
                                <x-input-error :messages="$errors->get('quantity')" class="mt-1" />
                            </div>
                            <div x-show="type === 'purchase'">
                                <x-input-label for="unit_cost" :value="__('Rate / unit')" />
                                <x-text-input id="unit_cost" name="unit_cost" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('unit_cost', (float) $ingredient->cost_per_unit)" x-bind:disabled="type !== 'purchase'" />
                                <x-input-error :messages="$errors->get('unit_cost')" class="mt-1" />
                            </div>
                            <div class="col-span-2">
                                <x-input-label for="notes" :value="__('Notes / reason')" />
                                <x-text-input id="notes" name="notes" class="mt-1 block w-full" :value="old('notes')" x-bind:placeholder="type === 'purchase' ? 'Bill no., supplier' : (type === 'wastage' ? 'Spoiled, expired...' : '')" />
                                <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                            </div>
                            <div class="col-span-2 md:col-span-4 flex justify-end">
                                <x-primary-button>{{ __('Save entry') }}</x-primary-button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            @if ($menuItems->isNotEmpty())
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-2">{{ __('Used in recipes') }}</h3>
                    <div class="flex flex-wrap gap-2 text-sm">
                        @foreach ($menuItems as $mi)
                            <span class="px-2 py-1 rounded bg-gray-100">{{ $mi->name }}: {{ $ingredient->format($mi->pivot->quantity) }} / {{ __('portion') }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <h3 class="font-semibold text-gray-800 mb-2">{{ __('Stock history') }}</h3>
                @include('inventory.movements._table', ['showIngredient' => false])
            </div>
        </div>
    </div>
</x-app-layout>
