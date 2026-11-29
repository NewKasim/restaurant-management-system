{{-- Low stock alert banner. Visible only to users who manage inventory. --}}
@can('viewAny', App\Models\Ingredient::class)
    @php($lowItems = App\Models\Ingredient::lowStock()->orderByRaw('current_stock - min_stock')->limit(8)->get())
    @if ($lowItems->isNotEmpty())
        <div {{ $attributes->merge(['class' => 'rounded-lg border border-amber-300 bg-amber-50 p-4']) }}>
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-semibold text-amber-900">⚠ {{ __('Low stock alert') }}</h3>
                <a href="{{ route('inventory.ingredients.index', ['stock' => 'low']) }}" class="text-sm text-amber-900 underline">{{ __('View all') }}</a>
            </div>
            <ul class="mt-2 flex flex-wrap gap-2 text-sm">
                @foreach ($lowItems as $item)
                    <li>
                        <a href="{{ route('inventory.ingredients.show', $item) }}" @class(['inline-block px-2 py-1 rounded', 'bg-red-100 text-red-800' => $item->isOut(), 'bg-white text-amber-900 border border-amber-200' => ! $item->isOut()])>
                            {{ $item->name }}: {{ $item->format($item->current_stock) }}
                            <span class="text-xs opacity-75">({{ __('min') }} {{ $item->format($item->min_stock) }})</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endcan
