<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Recipe') }}: {{ $item->name }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <a href="{{ route('menu.items.edit', $item) }}" class="text-sm text-gray-600">&larr; {{ __('Back to item') }}</a>
            <x-flash />

            <p class="text-sm text-gray-600">{{ __('Raw material used for ONE portion. Stock is deducted automatically when the kitchen starts preparing this item.') }}</p>

            @if ($ingredients->isEmpty())
                <div class="bg-white shadow-sm rounded-lg p-4 text-sm text-gray-600">
                    {{ __('No raw materials yet.') }}
                    @can('create', App\Models\Ingredient::class)
                        <a href="{{ route('inventory.ingredients.create') }}" class="text-indigo-700 underline">{{ __('Add raw material') }}</a>
                    @endcan
                </div>
            @else
                <form method="POST" action="{{ route('menu.items.recipe.update', $item) }}" class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-3"
                      x-data="{ lines: {{ Js::from(array_values($lines) ?: [['ingredient_id' => '', 'quantity' => '']]) }}, units: {{ Js::from($ingredients->mapWithKeys(fn ($i) => [$i->id => $i->unit->value])) }} }">
                    @csrf @method('PUT')

                    <template x-for="(line, index) in lines" :key="index">
                        <div class="flex gap-2 items-center">
                            <select :name="`lines[${index}][ingredient_id]`" x-model="line.ingredient_id" class="flex-1 border-gray-300 rounded-md shadow-sm text-sm">
                                <option value="">{{ __('Select raw material') }}</option>
                                @foreach ($ingredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->name }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.001" min="0" :name="`lines[${index}][quantity]`" x-model="line.quantity" placeholder="0.250" class="w-28 border-gray-300 rounded-md shadow-sm text-sm">
                            <span class="w-10 text-sm text-gray-500" x-text="units[line.ingredient_id] || ''"></span>
                            <button type="button" @click="lines.splice(index, 1)" class="text-red-600 text-sm" aria-label="{{ __('Remove') }}">✕</button>
                        </div>
                    </template>

                    @foreach ($errors->get('lines.*') as $messages)
                        <x-input-error :messages="$messages" />
                    @endforeach

                    <div class="flex justify-between gap-2">
                        <button type="button" @click="lines.push({ ingredient_id: '', quantity: '' })" class="text-sm text-indigo-700">+ {{ __('Add line') }}</button>
                        <x-primary-button>{{ __('Save recipe') }}</x-primary-button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
