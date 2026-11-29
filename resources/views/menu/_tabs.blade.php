<div class="flex gap-2 text-sm">
    <a href="{{ route('menu.items.index') }}" @class(['px-3 py-1.5 rounded-md', 'bg-indigo-600 text-white' => request()->routeIs('menu.items.*'), 'bg-white text-gray-700 border' => ! request()->routeIs('menu.items.*')])>{{ __('Items') }}</a>
    @can('viewAny', App\Models\MenuCategory::class)
        <a href="{{ route('menu.categories.index') }}" @class(['px-3 py-1.5 rounded-md', 'bg-indigo-600 text-white' => request()->routeIs('menu.categories.*'), 'bg-white text-gray-700 border' => ! request()->routeIs('menu.categories.*')])>{{ __('Categories') }}</a>
    @endcan
</div>
