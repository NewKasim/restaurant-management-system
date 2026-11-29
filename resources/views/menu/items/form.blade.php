<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $item->exists ? __('Edit Menu Item') : __('New Menu Item') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @if ($categories->isEmpty())
                <div class="mb-4 rounded-md bg-yellow-50 p-3 text-sm text-yellow-800">
                    {{ __('Create a category first.') }} <a href="{{ route('menu.categories.create') }}" class="underline">{{ __('Add category') }}</a>
                </div>
            @endif

            <form method="POST" enctype="multipart/form-data"
                  action="{{ $item->exists ? route('menu.items.update', $item) : route('menu.items.store') }}"
                  class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-4">
                @csrf
                @if ($item->exists) @method('PUT') @endif

                <div class="flex flex-col sm:flex-row sm:items-center gap-4" x-data="{ preview: @js($item->imageUrl()) }">
                    <div class="h-28 w-28 rounded-lg border bg-gray-50 flex items-center justify-center overflow-hidden">
                        <template x-if="preview"><img :src="preview" alt="" class="h-full w-full object-cover"></template>
                        <template x-if="!preview"><span class="text-xs text-gray-400">{{ __('No image') }}</span></template>
                    </div>
                    <div class="space-y-2">
                        <x-input-label for="image" :value="__('Image (JPG/PNG/WEBP, max 2 MB)')" />
                        <input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp"
                               @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"
                               class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-700">
                        @if ($item->image_path)
                            <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" name="remove_image" value="1" class="rounded border-gray-300"> {{ __('Remove current image') }}
                            </label>
                        @endif
                        <x-input-error :messages="$errors->get('image')" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <x-input-label for="name" :value="__('Item name *')" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $item->name)" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="menu_category_id" :value="__('Category *')" />
                        <select id="menu_category_id" name="menu_category_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">{{ __('Choose...') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('menu_category_id', $item->menu_category_id ?? request('category')) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('menu_category_id')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="price" :value="__('Price').' ('.setting('currency_symbol').') *'" />
                        <x-text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('price', $item->price)" required />
                        <x-input-error :messages="$errors->get('price')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label :value="__('Food type *')" />
                        <div class="mt-2 flex flex-wrap gap-4">
                            @foreach ($foodTypes as $type)
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="radio" name="food_type" value="{{ $type->value }}" class="border-gray-300"
                                           @checked(old('food_type', $item->food_type?->value) === $type->value)>
                                    <x-food-type-icon :type="$type" /> {{ $type->label() }}
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('food_type')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="description" :value="__('Description')" />
                        <textarea id="description" name="description" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $item->description) }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="sort_order" :value="__('Display order')" />
                        <x-text-input id="sort_order" name="sort_order" type="number" min="0" class="mt-1 block w-full" :value="old('sort_order', $item->sort_order ?? 0)" />
                        <x-input-error :messages="$errors->get('sort_order')" class="mt-1" />
                    </div>
                    <label class="flex items-center gap-2 sm:mt-6 text-sm text-gray-700">
                        <input type="hidden" name="is_available" value="0">
                        <input type="checkbox" name="is_available" value="1" class="rounded border-gray-300" @checked(old('is_available', $item->is_available))>
                        {{ __('Available for order') }}
                    </label>
                </div>

                <div class="flex justify-end items-center gap-2">
                    @if ($item->exists)
                        <a href="{{ route('menu.items.recipe.edit', $item) }}" class="me-auto text-sm text-indigo-700">🧾 {{ __('Recipe / raw materials') }}</a>
                    @endif
                    <a href="{{ route('menu.items.index') }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
