<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $category->exists ? __('Edit Category') : __('New Category') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ $category->exists ? route('menu.categories.update', $category) : route('menu.categories.store') }}" class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-4">
                @csrf
                @if ($category->exists) @method('PUT') @endif

                <div>
                    <x-input-label for="name" :value="__('Name *')" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $category->name)" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="description" :value="__('Description')" />
                    <x-text-input id="description" name="description" class="mt-1 block w-full" :value="old('description', $category->description)" />
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="sort_order" :value="__('Display order')" />
                        <x-text-input id="sort_order" name="sort_order" type="number" min="0" class="mt-1 block w-full" :value="old('sort_order', $category->sort_order ?? 0)" />
                        <x-input-error :messages="$errors->get('sort_order')" class="mt-1" />
                    </div>
                    <label class="flex items-center gap-2 mt-6 text-sm text-gray-700">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $category->is_active))>
                        {{ __('Show on menu') }}
                    </label>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('menu.categories.index') }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
