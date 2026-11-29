<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Menu Categories') }}</h2>
            <a href="{{ route('menu.categories.create') }}" class="inline-flex items-center px-3 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">+ {{ __('Add') }}</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @include('menu._tabs')
            <x-flash />

            <div class="bg-white shadow-sm sm:rounded-lg divide-y divide-gray-100">
                @forelse ($categories as $category)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-gray-900">{{ $category->name }}</span>
                                @unless ($category->is_active)
                                    <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600">{{ __('Hidden') }}</span>
                                @endunless
                            </div>
                            <div class="text-sm text-gray-500">
                                {{ $category->items_count }} {{ __('items') }} · {{ __('Order') }} #{{ $category->sort_order }}
                                @if ($category->description) · {{ $category->description }} @endif
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('menu.items.index', ['category' => $category->id]) }}" class="px-3 py-1.5 text-sm rounded-md border text-gray-700">{{ __('View items') }}</a>
                            <a href="{{ route('menu.categories.edit', $category) }}" class="px-3 py-1.5 text-sm rounded-md border text-indigo-700">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('menu.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 text-sm rounded-md border text-red-600 disabled:opacity-40" @disabled($category->items_count > 0) title="{{ $category->items_count ? __('Category has items') : '' }}">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="p-6 text-center text-gray-500">{{ __('No categories yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
