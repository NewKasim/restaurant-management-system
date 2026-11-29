{{-- Stock ledger rows. $movements, $showIngredient --}}
<div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-gray-50 text-left text-gray-600">
            <tr>
                <th class="px-4 py-2">{{ __('Date') }}</th>
                @if ($showIngredient) <th class="px-4 py-2">{{ __('Raw material') }}</th> @endif
                <th class="px-4 py-2">{{ __('Type') }}</th>
                <th class="px-4 py-2 text-right">{{ __('Qty') }}</th>
                <th class="px-4 py-2 text-right">{{ __('Balance') }}</th>
                <th class="px-4 py-2 hidden md:table-cell">{{ __('Notes') }}</th>
                <th class="px-4 py-2 hidden sm:table-cell">{{ __('By') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse ($movements as $m)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap text-gray-600">{{ $m->created_at->format('d M, h:i A') }}</td>
                    @if ($showIngredient)
                        <td class="px-4 py-2"><a href="{{ route('inventory.ingredients.show', $m->ingredient) }}" class="text-indigo-700">{{ $m->ingredient->name }}</a></td>
                    @endif
                    <td class="px-4 py-2"><span class="px-2 py-0.5 rounded text-xs {{ $m->type->badgeClasses() }}">{{ $m->type->label() }}</span></td>
                    <td @class(['px-4 py-2 text-right font-semibold whitespace-nowrap', 'text-green-700' => $m->quantity > 0, 'text-red-700' => $m->quantity < 0])>
                        {{ $m->quantity > 0 ? '+' : '' }}{{ $m->ingredient->format($m->quantity) }}
                    </td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">{{ $m->ingredient->format($m->balance_after) }}</td>
                    <td class="px-4 py-2 text-gray-600 hidden md:table-cell">{{ $m->notes }}</td>
                    <td class="px-4 py-2 text-gray-600 hidden sm:table-cell">{{ $m->user?->name ?? __('System') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">{{ __('No stock entries yet.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $movements->links() }}</div>
