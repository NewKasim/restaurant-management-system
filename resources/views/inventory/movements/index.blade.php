<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Stock Ledger') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('inventory._tabs')

            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-2 md:grid-cols-5 gap-3">
                <input type="date" name="from" value="{{ $filters['from'] }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                <input type="date" name="to" value="{{ $filters['to'] }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                <select name="type" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <select name="ingredient" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">{{ __('All raw materials') }}</option>
                    @foreach ($ingredients as $ing)
                        <option value="{{ $ing->id }}" @selected(($filters['ingredient'] ?? '') == $ing->id)>{{ $ing->name }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2 col-span-2 md:col-span-1">
                    <x-primary-button class="flex-1 justify-center">{{ __('Filter') }}</x-primary-button>
                    <a href="{{ route('inventory.movements.index') }}" class="px-3 py-2 text-sm rounded-md border text-gray-700">{{ __('Reset') }}</a>
                </div>
            </form>

            @include('inventory.movements._table', ['showIngredient' => true])
        </div>
    </div>
</x-app-layout>
