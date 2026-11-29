<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('New Order') }}</h2>
    </x-slot>

    <div class="py-4 sm:py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash />

            <form method="POST" action="{{ route('orders.store') }}" x-data="{ type: @js(old('type', $selectedType)) }">
                @csrf
                <x-order-pos :menu="$menu">
                    <x-slot name="header">
                        {{-- Order type --}}
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($types as $type)
                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="{{ $type->value }}" x-model="type" class="sr-only peer">
                                    <span class="block text-center rounded-md border-2 py-2 text-sm peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700">
                                        {{ $type->icon() }} {{ $type->label() }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('type')" class="mt-1" />

                        {{-- Dine-in --}}
                        <div x-show="type === 'dine_in'" class="grid grid-cols-3 gap-2 mt-3">
                            <div class="col-span-2">
                                <x-input-label for="restaurant_table_id" :value="__('Table *')" />
                                <select id="restaurant_table_id" name="restaurant_table_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm" x-bind:disabled="type !== 'dine_in'">
                                    <option value="">{{ __('Choose table') }}</option>
                                    @foreach ($tables->groupBy(fn ($t) => $t->area ?: 'General') as $area => $areaTables)
                                        <optgroup label="{{ $area }}">
                                            @foreach ($areaTables as $table)
                                                <option value="{{ $table->id }}" @selected(old('restaurant_table_id', $selectedTable) == $table->id)>
                                                    {{ $table->number }} ({{ $table->capacity }} seats){{ $table->status->value === 'reserved' ? ' · reserved' : '' }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('restaurant_table_id')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="guests" :value="__('Guests')" />
                                <x-text-input id="guests" name="guests" type="number" min="1" max="50" class="mt-1 block w-full text-sm" :value="old('guests')" />
                                <x-input-error :messages="$errors->get('guests')" class="mt-1" />
                            </div>
                        </div>

                        {{-- Customer (optional for takeaway, required for delivery) --}}
                        <div x-show="type !== 'dine_in'" x-cloak class="grid grid-cols-2 gap-2 mt-3">
                            <div>
                                <x-input-label for="customer_name" :value="__('Customer name')" />
                                <x-text-input id="customer_name" name="customer_name" class="mt-1 block w-full text-sm" :value="old('customer_name')" />
                                <x-input-error :messages="$errors->get('customer_name')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="customer_phone" :value="__('Phone')" />
                                <x-text-input id="customer_phone" name="customer_phone" type="tel" maxlength="10" class="mt-1 block w-full text-sm" :value="old('customer_phone')" />
                                <x-input-error :messages="$errors->get('customer_phone')" class="mt-1" />
                            </div>
                            <div class="col-span-2" x-show="type === 'delivery'">
                                <x-input-label for="delivery_address" :value="__('Delivery address *')" />
                                <textarea id="delivery_address" name="delivery_address" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">{{ old('delivery_address') }}</textarea>
                                <x-input-error :messages="$errors->get('delivery_address')" class="mt-1" />
                            </div>
                        </div>

                        <div class="mt-3">
                            <x-text-input name="notes" class="block w-full text-sm" :value="old('notes')" placeholder="{{ __('Order note (optional)') }}" />
                            <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                        </div>
                    </x-slot>
                </x-order-pos>
            </form>
        </div>
    </div>
</x-app-layout>
